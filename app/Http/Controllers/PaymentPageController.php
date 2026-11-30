<?php

namespace App\Http\Controllers;

use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Services\Payments\XenditPayments;
use App\Support\StoreSettings;
use Illuminate\Support\Arr;
use RuntimeException;

class PaymentPageController extends Controller
{
    public function __construct(private XenditPayments $payments) {}

    private function ownedRecord(string $kind, int $id): Transaction|JokiOrder
    {
        $record = $kind === 'akun' ? Transaction::findOrFail($id) : JokiOrder::findOrFail($id);
        abort_unless($record->user_id === auth()->id(), 403);

        return $record;
    }

    private function detailUrl(string $kind, int $id): string
    {
        return route($kind === 'akun' ? 'payment.success' : 'joki-orders.show', $id);
    }

    private function sandboxSimulationEnabled(): bool
    {
        return ! app()->environment('production') && $this->payments->isTestMode();
    }

    // Simulate Payment API Xendit hanya mendukung VA, OTC, dan QR (diuji di sandbox 30-11-2026).
    // E-wallet di mode test: DANA/ShopeePay lewat halaman simulasi Xendit, OVO berhasil otomatis.
    private function simulatable(Transaction|JokiOrder $record): bool
    {
        $group = config('xendit.channels.' . $record->payment_channel . '.group');

        return $this->sandboxSimulationEnabled() && $record->xendit_payment_request_id && in_array($group, ['qris', 'va'], true);
    }

    private function ewalletTestHint(Transaction|JokiOrder $record): ?string
    {
        if (! $this->sandboxSimulationEnabled()) {
            return null;
        }

        return match ($record->payment_channel) {
            'OVO' => 'Mode test: pembayaran OVO di sandbox Xendit berhasil otomatis dalam beberapa detik. Tunggu status berubah.',
            'DANA', 'SHOPEEPAY' => 'Mode test: tekan tombol buka aplikasi, lalu pilih bayar berhasil di halaman simulasi Xendit.',
            default => null,
        };
    }

    public function show(string $kind, int $id)
    {
        $record = $this->ownedRecord($kind, $id);
        $detailUrl = $this->detailUrl($kind, $id);
        $status = $record->payment_status ?? $record->status;
        $account = $record instanceof Transaction;
        if (! in_array($status, ['pending', 'paid'], true)) {
            return redirect($detailUrl);
        }

        $number = $account ? $record->transaction_id : $record->order_number;
        $itemTitle = $account ? ($record->price_snapshot['judul'] ?? $record->akunGame?->judul ?? 'Akun game')
            : ($record->service_snapshot['judul'] ?? 'Jasa joki');
        if ($status === 'paid') {
            $amount = $record->paid_amount ?? $record->amount;

            return view('payment.already-paid', compact('number', 'itemTitle', 'amount', 'detailUrl'));
        }

        if (! $record->xendit_payment_request_id && $record->payment_link
            && ($account ? $record->getXenditInvoiceId() : $record->xendit_invoice_id)) {
            return redirect($record->payment_link);
        }

        $code = $record->payment_channel ?? 'INVOICE';
        $channel = StoreSettings::enabledChannels()[$code] ?? null;
        // Tagihan yang sudah diterbitkan tetap berlaku sampai tenggatnya.
        abort_if($channel === null && ! $record->xendit_payment_request_id, 404);
        $channel ??= config("xendit.channels.$code", []);

        $actions = $record->payment_action ?? [];
        $canSimulate = $this->simulatable($record);

        return view('payment.pay', [
            'kind' => $kind,
            'number' => $number,
            'itemTitle' => $itemTitle,
            'amount' => (int) $record->amount,
            'expiresAt' => $record->expired_at ?? now(),
            'channel' => $channel + ['code' => $code],
            'action' => XenditPayments::primaryAction($actions),
            'actions' => $actions,
            'statusUrl' => route('payment.pay.status', [$kind, $id]),
            'detailUrl' => $detailUrl,
            'cancelUrl' => route($account ? 'payment.cancel' : 'joki-orders.cancel', $id),
            'canSimulate' => $canSimulate,
            'ewalletTestHint' => $this->ewalletTestHint($record),
            'simulateUrl' => $canSimulate ? route('payment.pay.simulate', [$kind, $id]) : null,
            'otherMethodUrl' => $account ? route('payment.checkout', $record->akun_game_id)
                : route('joki.detail', $record->list_joki_id),
        ]);
    }

    public function status(string $kind, int $id)
    {
        $record = $this->ownedRecord($kind, $id);
        if (($record->payment_status ?? $record->status) === 'pending' && $record->xendit_payment_request_id) {
            try {
                $payment = $this->payments->get($record->xendit_payment_request_id);
            } catch (RuntimeException) {
                $payment = [];
            }

            if (($payment['status'] ?? null) === 'SUCCEEDED'
                && ($payment['reference_id'] ?? null) === ($record->transaction_id ?? $record->order_number)
                && ($payment['currency'] ?? null) === 'IDR'
                && is_numeric($payment['request_amount'] ?? null)
                && (int) $payment['request_amount'] === (int) $record->amount) {
                $record->markPaid([
                    'paid_amount' => (int) $payment['request_amount'],
                    'currency' => 'IDR',
                    'payment_method' => $payment['channel_code'] ?? null,
                    'paid_at' => now(),
                    'payment_details' => Arr::only($payment, [
                        'payment_request_id', 'latest_payment_id', 'status', 'channel_code', 'request_amount', 'currency',
                    ]),
                ]);
            }
            $record->refresh();
        }

        $status = $record->payment_status ?? $record->status;
        // Refund adalah tahap lanjutan setelah pembayaran diterima.
        if (in_array($status, ['refund_pending', 'refunded'], true)) {
            $status = $record->status_before_refund === 'exception' ? 'exception' : 'paid';
        }

        return response()->json([
            'status' => $status,
            'redirect' => $status === 'pending' ? null : $this->detailUrl($kind, $id),
        ]);
    }

    public function simulate(string $kind, int $id)
    {
        $record = $this->ownedRecord($kind, $id);
        abort_unless($this->simulatable($record), 404);
        $status = $record->payment_status ?? $record->status;
        if ($status === 'paid') {
            return redirect()->route('payment.pay', [$kind, $id]);
        }
        abort_unless($status === 'pending', 404);

        try {
            $this->payments->simulate($record->xendit_payment_request_id, $record->amount);
        } catch (RuntimeException) {
            return back()->with('error', 'Gagal mengirim simulasi pembayaran.');
        }

        return back()->with('success', 'Simulasi pembayaran dikirim. Status akan berubah dalam beberapa detik.');
    }
}
