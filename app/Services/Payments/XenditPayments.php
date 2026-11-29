<?php

namespace App\Services\Payments;

use App\Models\JokiOrder;
use App\Models\Transaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;
use Xendit\Invoice\InvoiceApi;

class XenditPayments
{
    private function client(): PendingRequest
    {
        return Http::baseUrl(config('xendit.api_url'))
            ->withBasicAuth((string) config('xendit.secret_key'), '')
            ->withHeaders(['api-version' => config('xendit.payments_api_version')])
            ->asJson()->acceptJson()->withoutRedirecting()->timeout(20);
    }

    private function request(string $method, string $path, array $body = []): array
    {
        try {
            $response = $this->client()->send($method, 'v3/payment_requests'.$path, $body ? ['json' => $body] : []);
        } catch (ConnectionException) {
            throw new RuntimeException('Layanan pembayaran tidak dapat dihubungi.');
        }

        if (! $response->successful() || ! is_array($response->json())) {
            throw new RuntimeException('Permintaan pembayaran gagal diproses.');
        }

        return $response->json();
    }

    public function create(array $body): array
    {
        return $this->request('POST', '', $body);
    }

    public function get(string $id): array
    {
        return $this->request('GET', '/'.rawurlencode($id));
    }

    public function cancel(string $id): bool
    {
        try {
            $response = $this->request('POST', '/'.rawurlencode($id).'/cancel');
            if (($response['status'] ?? null) === 'CANCELED') {
                return true;
            }
        } catch (Throwable) {
            // Status lokal sudah tersimpan.
        }

        Log::warning('Gagal membatalkan pembayaran Xendit', ['payment_request_id' => $id]);
        return false;
    }

    public function simulate(string $id, int $amount): array
    {
        return $this->request('POST', '/'.rawurlencode($id).'/simulate', ['amount' => $amount]);
    }

    public function isTestMode(): bool
    {
        return str_starts_with((string) config('xendit.secret_key'), 'xnd_development_');
    }

    public static function primaryAction(array $actions): ?array
    {
        foreach (['QR_STRING', 'VIRTUAL_ACCOUNT_NUMBER', 'DEEPLINK_URL', 'WEB_URL'] as $descriptor) {
            foreach ($actions as $action) {
                if (($action['descriptor'] ?? null) === $descriptor && is_string($action['value'] ?? null)) {
                    return $action;
                }
            }
        }

        return null;
    }

    public function startCheckout(Transaction|JokiOrder $record, ?string $phone): string
    {
        $account = $record instanceof Transaction;
        $link = route('payment.pay', [$account ? 'akun' : 'joki', $record->id]);
        $channel = $record->payment_channel;
        $properties = ['expires_at' => $record->expired_at->copy()->utc()->format('Y-m-d\TH:i:s\Z')];
        if (str_ends_with($channel, '_VIRTUAL_ACCOUNT')) {
            $properties['display_name'] = config('store.name');
        }
        if (in_array($channel, ['DANA', 'OVO', 'SHOPEEPAY'], true)) {
            $properties['success_return_url'] = $link;
            $properties['failure_return_url'] = $link;
        }
        if ($channel === 'OVO') {
            $properties['account_mobile_number'] = $phone;
        }

        $result = $this->create([
            'reference_id' => $account ? $record->transaction_id : $record->order_number,
            'type' => 'PAY',
            'country' => 'ID',
            'currency' => 'IDR',
            'request_amount' => $record->amount,
            'channel_code' => $channel,
            'channel_properties' => $properties,
            'description' => $account ? 'Pembelian akun: '.$record->price_snapshot['judul'] : 'Jasa joki: '.$record->service_snapshot['judul'],
        ]);
        $id = $result['payment_request_id'] ?? null;
        if (! is_string($id) || $id === '' || strlen($id) > 64) {
            throw new RuntimeException('ID pembayaran tidak tersedia.');
        }

        try {
            $actions = $result['actions'] ?? [];
            if (! is_array($actions) || ! array_is_list($actions)) {
                throw new RuntimeException('Instruksi pembayaran tidak valid.');
            }

            DB::transaction(function () use ($record, $account, $id, $link, $actions) {
                $fresh = $record->newQuery()->lockForUpdate()->findOrFail($record->id);
                $fresh->update([
                    'xendit_payment_request_id' => $id,
                    'payment_action' => $actions,
                    'payment_link' => $link,
                ]);
                // Pembeli atau scheduler bisa menutup tagihan selama permintaan HTTP.
                if (($account ? $fresh->status : $fresh->payment_status) !== 'pending') {
                    self::cancelAfterCommit($id);
                }
            });
        } catch (Throwable $e) {
            $this->cancel($id);
            throw $e;
        }

        return $link;
    }

    public static function cancelAfterCommit(?string $requestId, ?string $invoiceId = null): void
    {
        if (! $requestId && ! $invoiceId) {
            return;
        }

        DB::afterCommit(static function () use ($requestId, $invoiceId) {
            try {
                if ($requestId) {
                    app(self::class)->cancel($requestId);
                } else {
                    app(InvoiceApi::class)->expireInvoice($invoiceId);
                }
            } catch (Throwable) {
                Log::warning('Gagal menutup tagihan Xendit', ['id' => $requestId ?? $invoiceId]);
            }
        });
    }
}
