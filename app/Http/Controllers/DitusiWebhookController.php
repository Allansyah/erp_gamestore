<?php

namespace App\Http\Controllers;

use App\Models\DitusiProduct;
use App\Models\DitusiTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DitusiWebhookController extends Controller
{
    public function handleTransactionWebhook(Request $request)
    {
        $payload = $request->all();
        Log::info('DITUSI Transaction Webhook:', $payload);

        $token = $request->header('Authorization');
        $expectedToken = config('ditusi.webhook_token');

        if ($expectedToken && $token !== $expectedToken) {
            Log::warning('DITUSI webhook invalid token', ['token' => $token]);
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if (!isset($payload['data'])) {
            return response()->json(['message' => 'Invalid payload']);
        }

        $data = $payload['data'];
        $referenceId = $data['transactionReferenceId'] ?? null;

        if (!$referenceId) {
            return response()->json(['message' => 'No reference ID']);
        }

        $transaction = DitusiTransaction::where('reference_id', $referenceId)->first();

        if (!$transaction) {
            Log::warning('DITUSI webhook: transaction not found', ['reference_id' => $referenceId]);
            return response()->json(['message' => 'Transaction not found']);
        }

        $transaction->update([
            'status' => $data['status'] ?? $transaction->status,
            'error_message' => $data['errorMessage'] ?? null,
            'gross_amount' => $data['gross_amount'] ?? $transaction->gross_amount,
        ]);

        if (isset($data['status']) && $data['status'] === 'SUCCESS') {
            Log::info('DITUSI top-up SUCCESS', [
                'reference_id' => $referenceId,
                'transaction_id' => $transaction->ditusi_transaction_id,
            ]);
        }

        return response()->json(['message' => 'OK']);
    }

    public function handleProductWebhook(Request $request)
    {
        $payload = $request->all();
        Log::info('DITUSI Product Webhook:', $payload);

        $token = $request->header('Authorization');
        $expectedToken = config('ditusi.webhook_token');

        if ($expectedToken && $token !== $expectedToken) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if (!isset($payload['data'])) {
            return response()->json(['message' => 'Invalid payload']);
        }

        $data = $payload['data'];
        $productCode = $data['productCode'] ?? null;

        if ($productCode) {
            DitusiProduct::updateOrCreate(
                ['product_code' => $productCode],
                [
                    'game_name' => $data['gameName'] ?? '',
                    'name' => $data['productName'] ?? '',
                    'description' => $data['description'] ?? null,
                    'price' => $data['price'] ?? 0,
                    'in_game_currency' => $data['inGameCurrency'] ?? null,
                    'status' => $data['status'] ?? 'available',
                ]
            );
        }

        return response()->json(['message' => 'OK']);
    }
}
