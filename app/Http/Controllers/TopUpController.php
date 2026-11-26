<?php

namespace App\Http\Controllers;

use App\Models\DitusiGame;
use App\Models\DitusiProduct;
use App\Models\DitusiTransaction;
use App\Services\DitusiService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Xendit\Configuration;
use Xendit\Invoice\InvoiceApi;

class TopUpController extends Controller
{
    public function __construct()
    {
        // PAY-01: baca dari config (aman saat config:cache)
        Configuration::setXenditKey((string) config('xendit.secret_key'));
    }

    public function games()
    {
        $games = DitusiGame::where('is_active', true)->get();
        $title = 'Top Up Games';
        return view('topup.games', compact('games', 'title'));
    }

    public function products($gameCode)
    {
        $game = DitusiGame::where('game_code', $gameCode)->firstOrFail();
        $products = DitusiProduct::where('game_code', $gameCode)
            ->where('status', 'available')
            ->where('is_active', true)
            ->get();
        $title = 'Pilih Produk: ' . $game->title;
        return view('topup.products', compact('game', 'products', 'title'));
    }

    public function checkout($productCode)
    {
        $product = DitusiProduct::where('product_code', $productCode)->firstOrFail();
        $game = DitusiGame::where('game_code', $product->game_code)->first();
        $title = 'Checkout: ' . $product->name;
        return view('topup.checkout', compact('product', 'game', 'title'));
    }

    public function createOrder(Request $request, DitusiService $ditusi)
    {
        $request->validate([
            'product_code' => 'required|exists:ditusi_products,product_code',
            'user_id' => 'required|string',
            'server' => 'nullable|string',
        ]);

        $product = DitusiProduct::where('product_code', $request->product_code)->first();
        $user = auth()->user();
        $referenceId = 'TOPUP-' . date('Ymd') . '-' . strtoupper(Str::random(10));

        $formDetails = ['user_id' => $request->user_id];
        if ($request->filled('server')) {
            $formDetails['server'] = $request->server;
        }

        $transaction = DitusiTransaction::create([
            'user_id' => $user->id,
            'reference_id' => $referenceId,
            'product_code' => $product->product_code,
            'product_name' => $product->name,
            'game_name' => $product->game_name,
            'amount' => 1,
            'initial_price' => $product->price,
            'status' => 'PENDING ORDER',
            'form_details' => $formDetails,
        ]);

        try {
            $apiInstance = new InvoiceApi();
            $createInvoiceRequest = [
                'external_id' => $referenceId,
                'amount' => (float) $product->price,
                'payer_email' => $user->email,
                'description' => "Top Up {$product->game_name}: {$product->name}",
                'success_redirect_url' => route('topup.success', $transaction->id),
                'failure_redirect_url' => route('topup.failed', $transaction->id),
                'currency' => 'IDR',
            ];

            $response = $apiInstance->createInvoice($createInvoiceRequest);

            $transaction->update(['payment_link' => $response['invoice_url']]);

            return redirect($response['invoice_url']);
        } catch (\Exception $e) {
            \Log::error('Xendit Error (TopUp): ' . $e->getMessage());
            $transaction->update(['status' => 'REFUNDED', 'error_message' => $e->getMessage()]);
            return back()->with('error', 'Gagal membuat invoice: ' . $e->getMessage());
        }
    }

    public function handleXenditWebhook(Request $request)
    {
        $payload = $request->all();
        \Log::info('TopUp webhook received:', $payload);

        if (isset($payload['status']) && $payload['status'] == 'PAID') {
            $referenceId = $payload['external_id'];
            $transaction = DitusiTransaction::where('reference_id', $referenceId)->first();

            if ($transaction && $transaction->status === 'PENDING ORDER') {
                $transaction->update([
                    'status' => 'PROCESS',
                    'paid_at' => now(),
                ]);

                $this->processTopUp($transaction);
            }
        }

        return response()->json(['status' => 'success']);
    }

    protected function processTopUp(DitusiTransaction $transaction)
    {
        $ditusi = app(DitusiService::class);

        try {
            $response = $ditusi->createTransaction([
                'productCode' => $transaction->product_code,
                'amount' => $transaction->amount,
                'transactionReferenceId' => $transaction->reference_id,
                'initialPrice' => $transaction->initial_price,
                'formDetails' => $transaction->form_details,
            ]);

            if (isset($response['transactionId'])) {
                $transaction->update([
                    'ditusi_transaction_id' => $response['transactionId'],
                    'status' => $response['statusTransaction'] ?? 'PENDING ORDER',
                ]);
            } else {
                $transaction->update([
                    'status' => 'REFUNDED',
                    'error_message' => $response['message'] ?? 'Failed to create DITUSI transaction',
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('DITUSI transaction error: ' . $e->getMessage(), [
                'reference_id' => $transaction->reference_id,
            ]);
            $transaction->update([
                'status' => 'REFUNDED',
                'error_message' => $e->getMessage(),
            ]);
        }
    }

    public function success($transactionId)
    {
        $transaction = DitusiTransaction::findOrFail($transactionId);

        if ($transaction->user_id !== auth()->id()) {
            abort(403);
        }

        if ($transaction->status === 'PENDING ORDER' && $transaction->paid_at) {
            $this->processTopUp($transaction);
        }

        $title = 'Top Up Berhasil';
        return view('topup.success', compact('transaction', 'title'));
    }

    public function failed($transactionId)
    {
        $transaction = DitusiTransaction::findOrFail($transactionId);

        if ($transaction->user_id !== auth()->id()) {
            abort(403);
        }

        $title = 'Top Up Gagal';
        return view('topup.failed', compact('transaction', 'title'));
    }

    public function history()
    {
        $transactions = DitusiTransaction::where('user_id', auth()->id())
            ->latest()
            ->paginate(10);
        $title = 'Riwayat Top Up';
        return view('topup.history', compact('transactions', 'title'));
    }
}
