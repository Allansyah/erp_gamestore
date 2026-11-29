<?php

namespace App\Http\Controllers;

use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Services\Payments\XenditPayments;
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

    private function canSimulate(Transaction|JokiOrder $record): bool
    {
        return ! app()->environment('production') && $this->payments->isTestMode()
            && ($record->payment_status ?? $record->status) === 'pending' && $record->xendit_payment_request_id;
    }

    public function show(string $kind, int $id)
    {
        $record = $this->ownedRecord($kind, $id);
        $detailUrl = $this->detailUrl($kind, $id);
        if (($record->payment_status ?? $record->status) !== 'pending') {
            return redirect($detailUrl);
        }

        $account = $record instanceof Transaction;
        if (! $record->xendit_payment_request_id && $record->payment_link
            && ($account ? $record->getXenditInvoiceId() : $record->xendit_invoice_id)) {
            return redirect($record->payment_link);
        }

        $code = $record->payment_channel ?? 'INVOICE';
        $actions = $record->payment_action ?? [];
        $canSimulate = $this->canSimulate($record);

        return view('payment.pay', [
            'kind' => $kind,
            'number' => $account ? $record->transaction_id : $record->order_number,
            'itemTitle' => $account ? ($record->price_snapshot['judul'] ?? $record->akunGame?->judul ?? 'Akun game')
                : ($record->service_snapshot['judul'] ?? 'Jasa joki'),
            'amount' => (int) $record->amount,
            'expiresAt' => $record->expired_at ?? now(),
            'channel' => config("xendit.channels.$code", []) + ['code' => $code],
            'action' => XenditPayments::primaryAction($actions),
            'actions' => $actions,
            'statusUrl' => route('payment.pay.status', [$kind, $id]),
            'detailUrl' => $detailUrl,
            'cancelUrl' => route($account ? 'payment.cancel' : 'joki-orders.cancel', $id),
            'canSimulate' => $canSimulate,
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
        abort_unless($this->canSimulate($record), 404);

        try {
            $this->payments->simulate($record->xendit_payment_request_id, $record->amount);
        } catch (RuntimeException) {
            return back()->with('error', 'Gagal mengirim simulasi pembayaran.');
        }

        return back()->with('success', 'Simulasi pembayaran dikirim. Status akan berubah dalam beberapa detik.');
    }
}
