<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentCheckoutRequest;
use App\Services\Payments\XenditPayments;
use App\Support\StoreSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\AkunGame;
use App\Models\JokiOrder;
use App\Models\Transaction;
use Carbon\Carbon;
use Xendit\Configuration;
use Xendit\Invoice\InvoiceApi;

class PaymentController extends Controller
{
    // Batas waktu pembayaran (menit)
    // Batas bayar akun (keputusan owner 29-11-2026: 5 menit). Joki punya batas sendiri (JokiOrder).
    public const PAYMENT_TIMEOUT_MINUTES = 5;

    private const PAUSE_MESSAGE = 'Pemesanan akun sedang dijeda sementara oleh toko';

    public function __construct()
    {
        // PAY-01: baca dari config (aman saat config:cache)
        Configuration::setXenditKey((string) config('xendit.secret_key'));
    }

    public function checkout($akunId)
    {
        $akun = AkunGame::with(['game', 'kategoriAkun', 'server'])->findOrFail($akunId);
        $user = auth()->user();
        // Akun draf/tersembunyi/karantina tidak bisa dibeli (akun terjual tetap diteruskan ke alur pembeli)
        abort_if($akun->status !== 'sold' && (! $akun->is_active || $akun->quarantined_at), 404);

        if (in_array($akun->status, ['ready', 'pending'], true)) {
            $own = $this->activeUserTransaction($user->id, $akun->id);
            if ($own?->payment_link) {
                return redirect($own->payment_link);
            }
            if (StoreSettings::get('orders.akun_paused')) {
                return back()->with('error', self::PAUSE_MESSAGE);
            }
        }

        if ($akun->status === 'ready') {
            return view('payment.checkout-simple', compact('akun'));
        }

        if ($akun->status === 'pending') {
            return redirect()->route('account.detail', $akunId)
                ->with('error', 'Akun ini sedang dibeli orang lain. Silakan coba lagi nanti.');
        }

        if ($akun->status === 'sold' && $url = $this->paidAccountUrl($user->id, $akunId)) {
            return redirect($url);
        }

        return redirect()->route('account.detail', $akunId)
            ->with('error', 'Maaf, akun ini sudah terjual!');
    }

    public function createInvoice(PaymentCheckoutRequest $request, $akunId)
    {
        $user = auth()->user();

        // Kunci baris akun selama proses agar tidak ada pembeli lain yang masuk
        $result = DB::transaction(function () use ($akunId, $user, $request) {
            $akun = AkunGame::whereKey($akunId)->lockForUpdate()->firstOrFail();

            if ($akun->status === 'sold') {
                $url = $this->paidAccountUrl($user->id, $akunId);

                return $url ? ['redirect' => $url] : ['error' => 'Maaf, akun ini sudah terjual!'];
            }

            if (! $akun->is_active || $akun->quarantined_at) {
                return ['error' => 'Akun ini sedang tidak tersedia.'];
            }

            // Transaksi pending milik user ini yang masih berlaku
            $ownActive = Transaction::where('akun_game_id', $akun->id)
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            if ($ownActive && $ownActive->expired_at && $ownActive->expired_at->isFuture()) {
                if ($ownActive->payment_link) {
                    return ['redirect' => $ownActive->payment_link];
                }
                if ($ownActive->payment_channel || $request->directChannel()) {
                    return ['error' => 'Pembayaran sedang dibuat. Silakan coba lagi sebentar.'];
                }
            } elseif ($ownActive) {
                // Sudah lewat batas waktu → expirekan dan lepas kunci
                $ownActive->markExpired();
            }

            if (StoreSettings::get('orders.akun_paused')) {
                return ['paused' => true];
            }

            $request->validateNewPayment((int) $akun->harga_jual);

            // Transaksi pending lama milik user ini yang belum di-expire scheduler
            $staleTransactions = Transaction::where('akun_game_id', $akun->id)
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->where('expired_at', '<=', now())
                ->get();
            foreach ($staleTransactions as $stale) {
                $stale->markExpired();
            }

            if ($akun->status === 'pending') {
                // Masih dikunci transaksi orang lain?
                $otherActive = Transaction::where('akun_game_id', $akun->id)
                    ->where('status', 'pending')
                    ->where('expired_at', '>', now())
                    ->where('user_id', '!=', $user->id)
                    ->exists();

                if ($otherActive) {
                    return ['error' => 'Akun ini sedang dibeli orang lain. Silakan coba lagi beberapa saat lagi.'];
                }

                // Kunci basi (tidak ada transaksi aktif) → lepas
                $akun->update(['status' => 'ready']);
            }

            if ($akun->status !== 'ready') {
                return ['error' => 'Status akun tidak tersedia untuk dibeli.'];
            }

            // Generate transaction ID unik
            $transactionId = 'INV-' . date('Ymd') . '-' . time() . '-' . $akun->id . '-' . rand(100, 999);

            $transaction = Transaction::create([
                'akun_game_id' => $akun->id,
                'user_id' => $user->id,
                'transaction_id' => $transactionId,
                'amount' => $akun->harga_jual,
                'payment_channel' => $request->directChannel(),
                'currency' => 'IDR',
                'policy_snapshot' => StoreSettings::policySnapshot(),
                // Snapshot agar perubahan katalog tidak mengubah riwayat (PAY-02)
                'price_snapshot' => [
                    'judul' => $akun->judul,
                    'unique_code' => $akun->unique_code,
                    'game_id' => $akun->game_id,
                    'harga_jual' => (int) $akun->harga_jual,
                ],
                'status' => 'pending',
                'expired_at' => Carbon::now()->addMinutes(self::PAYMENT_TIMEOUT_MINUTES),
            ]);

            // Kunci akun: tidak bisa dibeli pembeli lain selama proses pembayaran
            $akun->update(['status' => 'pending']);

            return ['transaction' => $transaction];
        });

        if (isset($result['redirect'])) {
            return redirect($result['redirect']);
        }

        if (isset($result['paused'])) {
            return back()->with('error', self::PAUSE_MESSAGE);
        }

        if (isset($result['error'])) {
            return redirect()->route('account.detail', $akunId)
                ->with('error', $result['error']);
        }

        $transaction = $result['transaction'];

        if ($transaction->payment_channel) {
            try {
                return redirect(app(XenditPayments::class)->startCheckout($transaction, $request->phone()));
            } catch (\Throwable) {
                $transaction->markExpired();

                return back()->with('error', 'Gagal membuat pembayaran. Silakan coba lagi atau pilih metode lain.');
            }
        }

        try {
            // Buat invoice di Xendit
            $apiInstance = app(InvoiceApi::class);

            $createInvoiceRequest = [
                'external_id' => $transaction->transaction_id,
                'amount' => (float) $transaction->amount,
                'payer_email' => $user->email,
                'description' => "Pembelian Akun Game: {$transaction->akunGame->judul}",
                'success_redirect_url' => route('payment.success', $transaction->id),
                'failure_redirect_url' => route('payment.failed', $transaction->id),
                'currency' => 'IDR',
                // Selaraskan kedaluwarsa invoice Xendit dengan expired_at lokal
                'invoice_duration' => self::PAYMENT_TIMEOUT_MINUTES * 60,
            ];

            $response = $apiInstance->createInvoice($createInvoiceRequest);

            $transaction->update([
                'xendit_invoice_id' => $response['id'],
                'payment_link' => $response['invoice_url'],
                'payment_details' => $response,
            ]);

            return redirect($response['invoice_url']);

        } catch (\Exception $e) {
            \Log::error('Xendit Error: ' . $e->getMessage());

            // Gagal membuat invoice → expirekan transaksi dan lepas kunci akun
            $transaction->markExpired();

            return back()->with('error', 'Gagal membuat invoice pembayaran. Silakan coba lagi.');
        }
    }

    public function cancel($transactionId)
    {
        $transaction = Transaction::findOrFail($transactionId);

        if ($transaction->user_id !== auth()->id()) {
            abort(403);
        }

        if (! $transaction->markExpired('cancelled')) {
            return redirect()->route('payment.history')
                ->with('error', 'Hanya transaksi berstatus pending yang bisa dibatalkan.');
        }

        return redirect()->route('payment.history')
            ->with('success', 'Pembelian dibatalkan. Akun telah dilepas untuk pembeli lain.');
    }

    public function handleWebhook(Request $request)
    {
        $payload = $request->all();

        // Log seperlunya saja (tanpa data pembayaran/pelanggan lengkap)
        \Log::info('Webhook received', [
            'id' => $payload['id'] ?? null,
            'external_id' => $payload['external_id'] ?? null,
            'status' => $payload['status'] ?? null,
        ]);

        // Verifikasi token callback dari Xendit — fail closed bila token belum dikonfigurasi (SEC-05)
        $expectedToken = (string) config('xendit.webhook_verification_token');
        if ($expectedToken === '') {
            \Log::error('Webhook ditolak: XENDIT_WEBHOOK_VERIFICATION_TOKEN belum dikonfigurasi');
            return response()->json(['status' => 'webhook not configured'], 503);
        }

        $receivedToken = (string) $request->header('x-callback-token');
        if ($receivedToken === '' || !hash_equals($expectedToken, $receivedToken)) {
            \Log::warning('Webhook ditolak: token verifikasi tidak cocok');
            return response()->json(['status' => 'invalid token'], 401);
        }

        $status = strtoupper((string) ($payload['status'] ?? ''));
        $externalId = (string) ($payload['external_id'] ?? '');

        // Dispatcher per lini bisnis berdasarkan prefix external_id (1.11).
        // INV- = jual akun, JOKI- = jasa joki (Phase 3). Prefix lain diabaikan.
        if (str_starts_with($externalId, 'JOKI-')) {
            return $this->handleJokiWebhook($payload, $status, $externalId);
        }
        if (! str_starts_with($externalId, 'INV-')) {
            return response()->json(['status' => 'ignored']);
        }

        $transaction = Transaction::where('transaction_id', $externalId)->first();

        if (!$transaction) {
            \Log::warning('Webhook: transaksi tidak ditemukan', ['external_id' => $externalId]);
            return response()->json(['status' => 'not found']);
        }

        if ($transaction->payment_channel || $transaction->xendit_payment_request_id) {
            return response()->json(['status' => 'ignored']);
        }

        // PAY-03: invoice ID harus cocok dengan invoice yang dibuat untuk transaksi ini
        $invoiceId = $transaction->getXenditInvoiceId();
        if ($invoiceId && ($payload['id'] ?? null) !== $invoiceId) {
            \Log::warning('Webhook ditolak: invoice ID tidak cocok', ['external_id' => $externalId]);
            return response()->json(['status' => 'invoice mismatch'], 422);
        }

        if (in_array($status, ['PAID', 'SETTLED'], true)) {
            // PAY-03: nominal & mata uang harus sesuai transaksi
            $amount = (int) round((float) ($payload['amount'] ?? -1));
            $paidAmount = isset($payload['paid_amount']) ? (int) round((float) $payload['paid_amount']) : $amount;
            $currency = strtoupper((string) ($payload['currency'] ?? 'IDR'));

            if ($amount !== (int) $transaction->amount || $paidAmount < (int) $transaction->amount || $currency !== 'IDR') {
                \Log::warning('Webhook ditolak: nominal/mata uang tidak cocok', [
                    'external_id' => $externalId,
                    'expected' => (int) $transaction->amount,
                    'amount' => $amount,
                    'paid_amount' => $paidAmount,
                    'currency' => $currency,
                ]);
                return response()->json(['status' => 'amount mismatch'], 422);
            }

            $outcome = $transaction->markPaid([
                'paid_amount' => $paidAmount,
                'currency' => $currency,
                'payment_method' => $payload['payment_channel'] ?? $payload['payment_method'] ?? null,
                'paid_at' => isset($payload['paid_at']) ? Carbon::parse($payload['paid_at']) : null,
                'payment_details' => array_intersect_key($payload, array_flip([
                    'id', 'external_id', 'status', 'amount', 'paid_amount', 'currency',
                    'payment_method', 'payment_channel', 'bank_code', 'paid_at',
                ])),
            ]);

            return response()->json(['status' => $outcome]);
        }

        if ($status === 'EXPIRED') {
            $transaction->markExpired();
        }

        return response()->json(['status' => 'success']);
    }

    public function success($transactionId)
    {
        $transaction = Transaction::findOrFail($transactionId);

        if ($transaction->user_id !== auth()->id()) {
            abort(403);
        }

        // Redirect bukan bukti bayar: verifikasi server-to-server ke Xendit sebelum menandai lunas
        if ($transaction->status === 'pending') {
            $payment = $this->fetchPaidInvoice($transaction);
            if ($payment) {
                $transaction->markPaid($payment);
            }
        }

        [$transaction, $akun] = DB::transaction(function () use ($transaction) {
            $fresh = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            $akun = $fresh->akunGame;

            // ACC-03: view hanya menampilkan kredensial untuk transaksi paid.
            if ($fresh->isPaid() && $akun) {
                if ($fresh->credentials_viewed_at === null) {
                    $fresh->update(['credentials_viewed_at' => now()]);
                }

                activity('kredensial')->performedOn($akun)->causedBy(auth()->user())
                    ->withProperties(['transaction_id' => $fresh->transaction_id])
                    ->log('pembeli membuka kredensial');
            }

            return [$fresh, $akun];
        });

        return view('payment.success', compact('transaction', 'akun'));
    }

    public function failed($transactionId)
    {
        $transaction = Transaction::findOrFail($transactionId);

        if ($transaction->user_id !== auth()->id()) {
            abort(403);
        }

        if ($transaction->isPaid()) {
            return redirect()->route('payment.pay', ['akun', $transaction->id]);
        }

        return view('payment.failed', compact('transaction'));
    }

    public function history()
    {
        // Fallback: expire transaksi kedaluwarsa saat halaman diakses
        Transaction::expireStalePending();

        $transactions = Transaction::with('akunGame')
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Phase 3: pembayaran jasa joki (10 terbaru; selengkapnya di halaman Pesanan Joki)
        JokiOrder::expireStalePayments();
        $jokiOrders = JokiOrder::where('user_id', auth()->id())->latest('id')->limit(10)->get();

        return view('payment.history', compact('transactions', 'jokiOrders'));
    }

    // JOK-02: webhook order joki — aturan verifikasi sama dengan jual akun (invoice ID, nominal, IDR)
    private function handleJokiWebhook(array $payload, string $status, string $externalId)
    {
        $order = JokiOrder::where('order_number', $externalId)->first();

        if (! $order) {
            \Log::warning('Webhook: order joki tidak ditemukan', ['external_id' => $externalId]);
            return response()->json(['status' => 'not found']);
        }

        if ($order->payment_channel || $order->xendit_payment_request_id) {
            return response()->json(['status' => 'ignored']);
        }

        if ($order->xendit_invoice_id && ($payload['id'] ?? null) !== $order->xendit_invoice_id) {
            \Log::warning('Webhook ditolak: invoice ID joki tidak cocok', ['external_id' => $externalId]);
            return response()->json(['status' => 'invoice mismatch'], 422);
        }

        if (in_array($status, ['PAID', 'SETTLED'], true)) {
            $amount = (int) round((float) ($payload['amount'] ?? -1));
            $paidAmount = isset($payload['paid_amount']) ? (int) round((float) $payload['paid_amount']) : $amount;
            $currency = strtoupper((string) ($payload['currency'] ?? 'IDR'));

            if ($amount !== $order->amount || $paidAmount < $order->amount || $currency !== 'IDR') {
                \Log::warning('Webhook ditolak: nominal/mata uang joki tidak cocok', [
                    'external_id' => $externalId, 'expected' => $order->amount, 'amount' => $amount,
                    'paid_amount' => $paidAmount, 'currency' => $currency,
                ]);
                return response()->json(['status' => 'amount mismatch'], 422);
            }

            $outcome = $order->markPaid([
                'paid_amount' => $paidAmount,
                'currency' => $currency,
                'payment_method' => $payload['payment_channel'] ?? $payload['payment_method'] ?? null,
                'paid_at' => isset($payload['paid_at']) ? Carbon::parse($payload['paid_at']) : null,
                'payment_details' => array_intersect_key($payload, array_flip([
                    'id', 'external_id', 'status', 'amount', 'paid_amount', 'currency',
                    'payment_method', 'payment_channel', 'bank_code', 'paid_at',
                ])),
            ]);

            return response()->json(['status' => $outcome]);
        }

        if ($status === 'EXPIRED') {
            $order->markPaymentClosed('expired');
        }

        return response()->json(['status' => 'success']);
    }

    private function paidAccountUrl(int $userId, int $akunId): ?string
    {
        $id = Transaction::paid()->where('user_id', $userId)->where('akun_game_id', $akunId)
            ->latest('id')->value('id');

        return $id ? route('payment.pay', ['akun', $id]) : null;
    }

    // Transaksi pending aktif milik user untuk suatu akun
    private function activeUserTransaction(int $userId, int $akunId): ?Transaction
    {
        return Transaction::where('akun_game_id', $akunId)
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->where('expired_at', '>', now())
            ->orderByDesc('id')
            ->first();
    }

    // Cek invoice sebenarnya ke API Xendit. Return data pembayaran bila lunas & nominal cocok, selain itu null.
    private function fetchPaidInvoice(Transaction $transaction): ?array
    {
        $invoiceId = $transaction->getXenditInvoiceId();

        if (!$invoiceId) {
            return null;
        }

        try {
            $invoice = app(InvoiceApi::class)->getInvoiceById($invoiceId);

            $status = strtoupper($this->enumValue($invoice->getStatus()));
            if (! in_array($status, ['PAID', 'SETTLED'], true)) {
                return null;
            }

            $amount = (int) round((float) $invoice->getAmount());
            $currency = strtoupper($this->enumValue($invoice->getCurrency()) ?: 'IDR');
            if ($amount !== (int) $transaction->amount || $currency !== 'IDR') {
                \Log::warning('Verifikasi invoice: nominal/mata uang tidak cocok', ['transaction_id' => $transaction->transaction_id]);
                return null;
            }

            return [
                'paid_amount' => $amount,
                'currency' => $currency,
                'payment_method' => $this->enumValue($invoice->getPaymentMethod()) ?: null,
            ];
        } catch (\Exception $e) {
            \Log::error('Gagal verifikasi invoice Xendit: ' . $e->getMessage());
            return null;
        }
    }

    // Nilai string dari enum SDK Xendit (objek dengan getValue) atau skalar
    private function enumValue($value): string
    {
        return is_object($value) && method_exists($value, 'getValue') ? (string) $value->getValue() : (string) $value;
    }
}
