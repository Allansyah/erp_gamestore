<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AkunGame;
use App\Models\Transaction;
use Carbon\Carbon;
use Xendit\Configuration;
use Xendit\Invoice\InvoiceApi;

class PaymentController extends Controller
{
    public function __construct()
    {
        Configuration::setXenditKey(env('XENDIT_SECRET_KEY'));
    }

    public function checkout($akunId)
    {
        $akun = AkunGame::with(['game', 'kategoriAkun', 'server'])->findOrFail($akunId);

        if ($akun->status !== 'ready') {
            return redirect()->route('account.detail', $akunId)
                ->with('error', 'Maaf, akun ini sudah terjual!');
        }
        
        return view('payment.checkout-simple', compact('akun'));
    }
    
    public function createInvoice(Request $request, $akunId)
    {
        $akun = AkunGame::findOrFail($akunId);
        $user = auth()->user();
        
        // Cek ulang status akun
        if ($akun->status !== 'ready') {
            return redirect()->route('account.detail', $akunId)
                ->with('error', 'Maaf, akun ini sudah terjual!');
        }
        
        // Cek apakah user sudah pernah membeli akun ini (pending)
        $existingTransaction = Transaction::where('akun_game_id', $akun->id)
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->first();
        
        if ($existingTransaction && $existingTransaction->payment_link) {
            return redirect($existingTransaction->payment_link);
        }
        
        // Generate transaction ID unik
        $transactionId = 'INV-' . date('Ymd') . '-' . time() . '-' . $akun->id . '-' . rand(100, 999);
        
        // Buat transaksi record
        $transaction = Transaction::create([
            'akun_game_id' => $akun->id,
            'user_id' => $user->id,
            'transaction_id' => $transactionId,
            'amount' => $akun->harga_jual,
            'status' => 'pending',
            'expired_at' => Carbon::now()->addDay(1)
        ]);
        
        try {
            // Buat invoice di Xendit
            $apiInstance = new InvoiceApi();
            
            $createInvoiceRequest = [
                'external_id' => $transaction->transaction_id,
                'amount' => (float) $akun->harga_jual,
                'payer_email' => $user->email,
                'description' => "Pembelian Akun Game: {$akun->judul}",
                'success_redirect_url' => route('payment.success', $transaction->id),
                'failure_redirect_url' => route('payment.failed', $transaction->id),
                'currency' => 'IDR'
            ];
            
            $response = $apiInstance->createInvoice($createInvoiceRequest);
            
            // Update transaction dengan payment link
            $transaction->update([
                'payment_link' => $response['invoice_url'],
                'payment_details' => json_encode($response)
            ]);
            
            return redirect($response['invoice_url']);
            
        } catch (\Exception $e) {
            \Log::error('Xendit Error: ' . $e->getMessage());
            $transaction->delete();
            return back()->with('error', 'Gagal membuat invoice: ' . $e->getMessage());
        }
    }
    
    public function handleWebhook(Request $request)
    {
        $payload = $request->all();
        
        \Log::info('Webhook received:', $payload);
        
        if (isset($payload['status']) && $payload['status'] == 'PAID') {
            $externalId = $payload['external_id'];
            $transaction = Transaction::where('transaction_id', $externalId)->first();
            
            if ($transaction && $transaction->status == 'pending') {
                $transaction->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'payment_details' => json_encode($payload)
                ]);
                
                $akun = AkunGame::find($transaction->akun_game_id);
                if ($akun && $akun->status === 'ready') {
                    $akun->update([
                        'status' => 'sold',
                        'sold_at' => now()
                    ]);
                }
            }
        }
        
        return response()->json(['status' => 'success']);
    }
    
    public function success($transactionId)
{
    $transaction = Transaction::with('akunGame')->findOrFail($transactionId);
    $akun = $transaction->akunGame;
    
    if ($transaction->user_id !== auth()->id()) {
        abort(403);
    }
    
    // FALLBACK: Update status jika webhook belum bekerja
    if ($transaction->status === 'pending') {
        \DB::beginTransaction();
        try {
            $transaction->update([
                'status' => 'paid',
                'paid_at' => now()
            ]);
            
            
            if ($akun && $akun->status === 'ready') {
                $akun->update([
                    'status' => 'sold',
                    'sold_at' => now()
                ]);
                \Log::info('Akun updated to sold via fallback', [
                    'akun_id' => $akun->id,
                    'transaction_id' => $transaction->id
                ]);
            }
            
            \DB::commit();
        } catch (\Exception $e) {
            \DB::rollBack();
            \Log::error('Fallback failed: ' . $e->getMessage());
        }
    }
    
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
}