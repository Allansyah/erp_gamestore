<?php

namespace App\Http\Controllers;

use App\Models\JokiOrder;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class XenditPaymentsWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $expectedToken = (string) config('xendit.webhook_verification_token');
        if ($expectedToken === '') {
            Log::error('Token webhook pembayaran Xendit belum dikonfigurasi');
            return response()->json(['status' => 'webhook not configured'], 503);
        }

        $receivedToken = (string) $request->header('x-callback-token');
        if ($receivedToken === '' || ! hash_equals($expectedToken, $receivedToken)) {
            Log::warning('Token webhook pembayaran Xendit tidak cocok');
            return response()->json(['status' => 'invalid token'], 401);
        }

        $event = $request->input('event');
        $data = $request->input('data', []);
        if (! is_array($data)) {
            return response()->json(['status' => 'ignored']); // isi rusak: abaikan tanpa error
        }
        if ($event !== 'payment.capture' || ($data['status'] ?? null) !== 'SUCCEEDED') {
            Log::info('Event pembayaran diabaikan', ['event' => is_string($event) ? $event : null]);
            return response()->json(['status' => 'ignored']);
        }

        $reference = $data['reference_id'] ?? null;
        if (is_string($reference) && str_starts_with($reference, 'INV-')) {
            $record = Transaction::where('transaction_id', $reference)->first();
        } elseif (is_string($reference) && str_starts_with($reference, 'JOKI-')) {
            $record = JokiOrder::where('order_number', $reference)->first();
        } else {
            return response()->json(['status' => 'ignored']);
        }
        if (! $record) {
            return response()->json(['status' => 'not found']);
        }

        if (! $record->xendit_payment_request_id || ($data['payment_request_id'] ?? null) !== $record->xendit_payment_request_id) {
            return response()->json(['status' => 'payment request mismatch'], 422);
        }

        $validator = Validator::make($data, [
            'currency' => ['required', 'in:IDR'],
            'channel_code' => ['sometimes', 'string', 'max:40'],
            'payment_id' => ['sometimes', 'string', 'max:64'],
            'captures' => ['nullable', 'array', 'list'],
            'captures.*.capture_amount' => ['required', 'numeric', 'min:0'],
            'captures.*.capture_timestamp' => ['nullable', 'date'],
            'request_amount' => ['required_without:captures', 'numeric', 'min:0'],
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 'invalid payment'], 422);
        }

        $captures = $data['captures'] ?? [];
        $amount = $captures ? array_sum(array_column($captures, 'capture_amount')) : $data['request_amount'];
        if ($amount != $record->amount) {
            return response()->json(['status' => 'amount mismatch'], 422);
        }

        $timestamp = $captures[0]['capture_timestamp'] ?? null;
        $outcome = $record->markPaid([
            'paid_amount' => (int) $amount,
            'currency' => 'IDR',
            'payment_method' => $data['channel_code'] ?? null,
            'paid_at' => $timestamp ? Carbon::parse($timestamp)->setTimezone(config('app.timezone')) : now(),
            'payment_details' => Arr::only($data, [
                'payment_request_id', 'payment_id', 'status', 'channel_code', 'request_amount', 'currency',
            ]),
        ]);

        return response()->json(['status' => $outcome]);
    }
}
