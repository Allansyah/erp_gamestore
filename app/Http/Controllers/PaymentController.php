<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\AkunGame;
use App\Models\Transaction;
use Carbon\Carbon;
use Xendit\Configuration;
use Xendit\Invoice\InvoiceApi;

class PaymentController extends Controller
{
    // Batas waktu pembayaran (menit)
    public const PAYMENT_TIMEOUT_MINUTES = 10;

    public function __construct()
    {
        Configuration::setXenditKey(env('XENDIT_SECRET_KEY'));
    }

    public function checkout($akunId)
    {
        $akun = AkunGame::with(['game', 'kategoriAkun', 'server'])->findOrFail($akunId);
        $user = auth()->user();

        if ($akun->status === 'ready') {
            // Jika user ini sudah punya transaksi aktif untuk akun ini, lanjutkan ke pembayaran
            $own = $this->activeUserTransaction($user->id, $akun->id);
            if ($own && $own->payment_link) {
                return redirect($own->payment_link);
            }

            return view('payment.checkout-simple', compact('akun'));
        }

        if ($akun->status === 'pending') {
            $own = $this->activeUserTransaction($user->id, $akun->id);
            if ($own && $own->payment_link) {
                return redirect($own->payment_link);
            }

            return redirect()->route('account.detail', $akunId)
                ->with('error', 'Akun ini sedang dibeli orang lain. Silakan coba lagi nanti.');
        }

        return redirect()->route('account.detail', $akunId)
            ->with('error', 'Maaf, akun ini sudah terjual!');
    }

    public function createInvoice(Request $request, $akunId)
    {
        $user = auth()->user();

        // Kunci baris akun selama proses agar tidak ada pembeli lain yang masuk
        $result = DB::transaction(function () use ($akunId, $user) {
            $akun = AkunGame::whereKey($akunId)->lockForUpdate()->firstOrFail();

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
            } elseif ($ownActive) {
                // Sudah lewat batas waktu → expirekan dan lepas kunci
                $ownActive->update(['status' => 'expired']);
            }

            // Transaksi pending lama milik user ini yang belum di-expire scheduler
            Transaction::where('akun_game_id', $akun->id)
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->where('expired_at', '<=', now())
                ->update(['status' => 'expired']);

            if ($akun->status === 'sold') {
                return ['error' => 'Maaf, akun ini sudah terjual!'];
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

        if (isset($result['error'])) {
            return redirect()->route('account.detail', $akunId)
                ->with('error', $result['error']);
        }

        $transaction = $result['transaction'];

        try {
            // Buat invoice di Xendit
            $apiInstance = new InvoiceApi();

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

        if ($transaction->status !== 'pending') {
            return redirect()->route('payment.history')
                ->with('error', 'Hanya transaksi berstatus pending yang bisa dibatalkan.');
        }

        // Matikan invoice Xendit agar tidak bisa dibayar setelah dibatalkan
        $invoiceId = $transaction->getXenditInvoiceId();
        if ($invoiceId) {
            try {
                (new InvoiceApi())->expireInvoice($invoiceId);
            } catch (\Exception $e) {
                \Log::warning('Gagal membatalkan invoice Xendit: ' . $e->getMessage());
            }
        }

        $transaction->markExpired();

        return redirect()->route('payment.history')
            ->with('success', 'Pembelian dibatalkan. Akun telah dilepas untuk pembeli lain.');
    }

    public function handleWebhook(Request $request)
    {
        $payload = $request->all();

        \Log::info('Webhook received:', $payload);

        // Verifikasi token callback dari Xendit
        $expectedToken = config('xendit.webhook_verification_token');
        if ($expectedToken) {
            $receivedToken = $request->header('x-callback-token');
            if (!$receivedToken || !hash_equals($expectedToken, $receivedToken)) {
                \Log::warning('Webhook ditolak: token verifikasi tidak cocok');
                return response()->json(['status' => 'invalid token'], 401);
            }
        }

        $status = strtoupper($payload['status'] ?? '');
        $externalId = $payload['external_id'] ?? null;

        if (!$externalId) {
            return response()->json(['status' => 'ignored']);
        }

        $transaction = Transaction::where('transaction_id', $externalId)->first();

        if (!$transaction) {
            \Log::warning('Webhook: transaksi tidak ditemukan', ['external_id' => $externalId]);
            return response()->json(['status' => 'not found']);
        }

        if (in_array($status, ['PAID', 'SETTLED'])) {
            $transaction->markPaid($payload);
        } elseif ($status === 'EXPIRED') {
            $transaction->markExpired();
        }

        return response()->json(['status' => 'success']);
    }

    public function success($transactionId)
    {
        $transaction = Transaction::with('akunGame')->findOrFail($transactionId);

        if ($transaction->user_id !== auth()->id()) {
            abort(403);
        }

        // Verifikasi status invoice langsung ke Xendit sebelum menandai lunas
        if ($transaction->status === 'pending') {
            if ($this->isInvoicePaid($transaction)) {
                $transaction->markPaid();
            }
        }

        $akun = $transaction->akunGame;

        return view('payment.success', compact('transaction', 'akun'));
    }

    public function failed($transactionId)
    {
        $transaction = Transaction::findOrFail($transactionId);

        if ($transaction->user_id !== auth()->id()) {
            abort(403);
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

        return view('payment.history', compact('transactions'));
    }

    public function testXendit()
    {
        try {
            $apiInstance = new InvoiceApi();

            $createInvoiceRequest = [
                'external_id' => 'TEST-' . time(),
                'amount' => 10000,
                'payer_email' => auth()->user()->email ?? 'test@example.com',
                'description' => 'Test Invoice',
            ];

            $response = $apiInstance->createInvoice($createInvoiceRequest);

            return response()->json([
                'success' => true,
                'invoice_url' => $response['invoice_url']
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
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

    // Cek status invoice sebenarnya ke API Xendit
    private function isInvoicePaid(Transaction $transaction): bool
    {
        $invoiceId = $transaction->getXenditInvoiceId();

        if (!$invoiceId) {
            return false;
        }

        try {
            $apiInstance = new InvoiceApi();
            $invoice = $apiInstance->getInvoiceById($invoiceId);

            $status = $invoice->getStatus();
            $status = is_object($status) && method_exists($status, 'getValue')
                ? $status->getValue()
                : (string) $status;

            return in_array(strtoupper($status), ['PAID', 'SETTLED'], true);
        } catch (\Exception $e) {
            \Log::error('Gagal verifikasi invoice Xendit: ' . $e->getMessage());
            return false;
        }
    }
}
