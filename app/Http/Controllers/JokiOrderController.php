<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentCheckoutRequest;
use App\Models\JokiOrder;
use App\Models\JokiOrderEvent;
use App\Models\ListJoki;
use App\Services\Payments\XenditPayments;
use App\Support\StoreSettings;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Xendit\Invoice\InvoiceApi;

/**
 * Phase 3 — sisi customer: pesan & bayar joki (JOK-01/02), timeline (JOK-04), konfirmasi/komplain (JOK-05).
 * Kepemilikan dicek server-side di setiap aksi.
 */
class JokiOrderController extends Controller
{
    public function store(PaymentCheckoutRequest $request, int $service)
    {
        $listJoki = ListJoki::with('game')->where('is_active', true)->where('status', 'ready')->findOrFail($service);
        $data = $request->validate([
            'game_user_id' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $user = $request->user();

        $order = DB::transaction(function () use ($listJoki, $user, $data, $request) {
            $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            // Masih ada tagihan aktif untuk layanan yang sama → lanjutkan pembayaran, jangan buat invoice ganda
            $active = JokiOrder::where('user_id', $user->id)->where('list_joki_id', $listJoki->id)
                ->where('payment_status', 'pending')->where('expired_at', '>', now())
                ->when(! $request->directChannel(), fn ($query) => $query->where(
                    fn ($bill) => $bill->whereNotNull('payment_link')->orWhereNotNull('payment_channel')
                ))
                ->latest('id')->first();
            if ($active) {
                return $active;
            }

            if (StoreSettings::get('orders.joki_paused')) {
                return null;
            }

            $request->validateNewPayment((int) $listJoki->harga);

            $order = JokiOrder::create([
                'order_number' => JokiOrder::generateOrderNumber(),
                'user_id' => $user->id,
                'list_joki_id' => $listJoki->id,
                'policy_snapshot' => StoreSettings::policySnapshot(),
                // Snapshot: perubahan katalog tidak mengubah order (JOK-01)
                'service_snapshot' => [
                    'judul' => $listJoki->judul,
                    'game' => $listJoki->game?->name,
                    'harga' => (int) $listJoki->harga,
                    'estimasi_waktu' => $listJoki->estimasi_waktu,
                    'package_requirement' => $listJoki->package_requirement,
                    'package_target' => $listJoki->package_target,
                ],
                'game_user_id' => $data['game_user_id'],
                'notes' => $data['notes'] ?? null,
                'amount' => (int) $listJoki->harga,
                'payment_channel' => $request->directChannel(),
                'currency' => 'IDR',
                'payment_status' => 'pending',
                'status' => 'waiting_payment',
                'expired_at' => now()->addMinutes(JokiOrder::PAYMENT_TIMEOUT_MINUTES),
            ]);
            $order->events()->create(['user_id' => $user->id, 'type' => 'status', 'to_status' => 'waiting_payment', 'note' => 'Order dibuat.']);

            return $order;
        });

        if ($order === null) {
            return back()->with('error', 'Pemesanan joki sedang dijeda sementara oleh toko');
        }

        if (! $order->wasRecentlyCreated) {
            return $order->payment_link ? redirect($order->payment_link)
                : back()->with('error', 'Pembayaran sedang dibuat. Silakan coba lagi sebentar.');
        }

        if ($order->payment_channel) {
            try {
                return redirect(app(XenditPayments::class)->startCheckout($order, $request->phone()));
            } catch (\Throwable) {
                $order->markPaymentClosed('expired');

                return back()->with('error', 'Gagal membuat pembayaran. Silakan coba lagi atau pilih metode lain.');
            }
        }

        try {
            $response = app(InvoiceApi::class)->createInvoice([
                'external_id' => $order->order_number,
                'amount' => (float) $order->amount,
                'payer_email' => $user->email,
                'description' => "Jasa Joki: {$listJoki->judul}",
                'success_redirect_url' => route('joki-orders.return', $order),
                'failure_redirect_url' => route('joki-orders.show', $order),
                'currency' => 'IDR',
                'invoice_duration' => JokiOrder::PAYMENT_TIMEOUT_MINUTES * 60,
            ]);

            $order->update([
                'xendit_invoice_id' => $response['id'],
                'payment_link' => $response['invoice_url'],
                'payment_details' => ['id' => $response['id'], 'status' => (string) ($response['status'] ?? '')],
            ]);

            return redirect($response['invoice_url']);
        } catch (\Throwable $e) {
            \Log::error('Xendit Error (joki): ' . $e->getMessage(), ['order_number' => $order->order_number]);
            $order->markPaymentClosed('expired');

            return redirect()->route('joki.detail', $listJoki->id)->with('error', 'Gagal membuat invoice pembayaran. Silakan coba lagi.');
        }
    }

    public function index(Request $request)
    {
        JokiOrder::expireStalePayments();

        $orders = JokiOrder::where('user_id', $request->user()->id)->latest('id')->paginate(10);

        return view('joki-orders.index', compact('orders'));
    }

    public function show(Request $request, JokiOrder $order)
    {
        $this->authorizeOwner($request, $order);
        $order->load(['events.user', 'assignee']);
        $refund = $order->refundRequests()->first();

        return view('joki-orders.show', compact('order', 'refund'));
    }

    // Redirect sukses dari Xendit BUKAN bukti bayar: cek server-to-server dulu
    public function paymentReturn(Request $request, JokiOrder $order)
    {
        $this->authorizeOwner($request, $order);

        if ($order->payment_status === 'pending' && ($payment = $this->fetchPaidInvoice($order))) {
            $order->markPaid($payment);
        }

        return redirect()->route('joki-orders.show', $order);
    }

    // Customer hanya boleh membatalkan tagihan yang BELUM dibayar (setelah bayar: hanya admin)
    public function cancel(Request $request, JokiOrder $order)
    {
        $this->authorizeOwner($request, $order);

        if (! $order->markPaymentClosed('cancelled', $request->user())) {
            return back()->with('error', 'Order yang sudah dibayar hanya bisa dibatalkan oleh admin.');
        }

        return redirect()->route('joki-orders.show', $order)->with('success', 'Order dibatalkan.');
    }

    public function confirm(Request $request, JokiOrder $order)
    {
        $this->authorizeOwner($request, $order);

        return $this->customerTransition($order, 'completed', $request, 'Dikonfirmasi selesai oleh pembeli.', 'Terima kasih! Order ditandai selesai.');
    }

    public function complain(Request $request, JokiOrder $order)
    {
        $this->authorizeOwner($request, $order);
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);

        if ($order->status !== 'awaiting_confirmation') {
            return back()->with('error', 'Komplain hanya bisa diajukan saat order menunggu konfirmasi.');
        }

        return $this->customerTransition($order, 'disputed', $request, $data['reason'], 'Komplain terkirim. Admin akan menindaklanjuti.', ['dispute_reason' => $data['reason']]);
    }

    // Bukti pengerjaan bersifat private: hanya pembeli, penjoki yang ditugaskan, dan admin
    public function attachment(Request $request, JokiOrder $order, JokiOrderEvent $event)
    {
        abort_unless($order->isVisibleTo($request->user()), 403);
        abort_unless($event->joki_order_id === $order->id && $event->attachment_path, 404);
        abort_unless(Storage::disk('local')->exists($event->attachment_path), 404);

        return Storage::disk('local')->response($event->attachment_path);
    }

    private function customerTransition(JokiOrder $order, string $to, Request $request, string $note, string $message, array $changes = [])
    {
        if ($order->status !== 'awaiting_confirmation') {
            return back()->with('error', 'Order belum menunggu konfirmasi.');
        }

        try {
            $order->transition($to, $request->user(), $note, $changes);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('joki-orders.show', $order)->with('success', $message);
    }

    private function authorizeOwner(Request $request, JokiOrder $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 403);
    }

    // Cek invoice ke API Xendit. Return data pembayaran bila lunas & nominal cocok, selain itu null.
    private function fetchPaidInvoice(JokiOrder $order): ?array
    {
        if (! $order->xendit_invoice_id) {
            return null;
        }

        try {
            $invoice = app(InvoiceApi::class)->getInvoiceById($order->xendit_invoice_id);
            $value = fn ($v) => is_object($v) && method_exists($v, 'getValue') ? (string) $v->getValue() : (string) $v;

            if (! in_array(strtoupper($value($invoice->getStatus())), ['PAID', 'SETTLED'], true)) {
                return null;
            }

            $amount = (int) round((float) $invoice->getAmount());
            $currency = strtoupper($value($invoice->getCurrency()) ?: 'IDR');
            if ($amount !== $order->amount || $currency !== 'IDR') {
                \Log::warning('Verifikasi invoice joki: nominal/mata uang tidak cocok', ['order_number' => $order->order_number]);
                return null;
            }

            return ['paid_amount' => $amount, 'currency' => $currency, 'payment_method' => $value($invoice->getPaymentMethod()) ?: null];
        } catch (\Throwable $e) {
            \Log::error('Gagal verifikasi invoice Xendit (joki): ' . $e->getMessage());
            return null;
        }
    }
}
