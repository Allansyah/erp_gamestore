<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DitusiService
{
    protected string $clientId;
    protected string $clientKey;
    protected string $baseUrl;

    public function __construct()
    {
        // Cast string: app tidak crash (TypeError) saat key Ditusi kosong (TOP-01 / T11)
        $this->clientId = (string) config('ditusi.client_id');
        $this->clientKey = (string) config('ditusi.client_key');
        $this->baseUrl = (string) (config('ditusi.use_sandbox')
            ? config('ditusi.sandbox_url')
            : config('ditusi.base_url'));
    }

    public function generateTokenSignature(string $timestamp): string
    {
        return hash('sha256', "{$this->clientKey}:{$timestamp}");
    }

    public function generateApiSignature(string $path, string $timestamp, string $body = '{}'): string
    {
        return hash('sha256', "{$path}:{$this->clientKey}:{$timestamp}:{$body}");
    }

    public function getAccessToken(): string
    {
        return Cache::remember('ditusi_access_token', 540, function () {
            $timestamp = now()->toIso8601String();
            $signature = $this->generateTokenSignature($timestamp);

            $response = Http::withHeaders([
                'X-CLIENT-ID' => $this->clientId,
                'X-TIMESTAMP' => $timestamp,
                'X-SIGNATURE' => $signature,
            ])->get("{$this->baseUrl}/access-token");

            $data = $response->json();

            if (!isset($data['accessToken'])) {
                Log::error('DITUSI: Failed to get access token', $data);
                throw new \RuntimeException('Failed to get DITUSI access token: ' . ($data['message'] ?? 'Unknown error'));
            }

            return $data['accessToken'];
        });
    }

    public function clearTokenCache(): void
    {
        Cache::forget('ditusi_access_token');
    }

    protected function apiRequest(string $method, string $path, array $queryParams = [], ?array $body = null): array
    {
        $token = $this->getAccessToken();
        $timestamp = now()->toIso8601String();

        $bodyJson = $body ? json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '{}';
        $signature = $this->generateApiSignature($path, $timestamp, $bodyJson);

        $url = $this->baseUrl . $path;

        $headers = [
            'Authorization' => "Bearer {$token}",
            'X-CLIENT-ID' => $this->clientId,
            'X-TIMESTAMP' => $timestamp,
            'X-SIGNATURE' => $signature,
            'Content-Type' => 'application/json',
        ];

        $http = Http::withHeaders($headers);

        $response = match ($method) {
            'GET' => $http->get($url, $queryParams),
            'POST' => $http->post($url, $body),
            default => throw new \InvalidArgumentException("Unsupported HTTP method: {$method}"),
        };

        $data = $response->json();

        if (isset($data['statusCode']) && $data['statusCode'] !== 20 && $data['statusCode'] !== 21) {
            Log::warning("DITUSI API error on {$method} {$path}", $data);
        }

        return $data;
    }

    public function getGames(?string $gameCode = null): array
    {
        $queryParams = [];
        if ($gameCode) {
            $queryParams['gameCode'] = $gameCode;
        }
        return $this->apiRequest('GET', '/game', $queryParams);
    }

    public function getProducts(?string $gameCode = null, ?string $productCode = null): array
    {
        $queryParams = [];
        if ($gameCode) {
            $queryParams['gameCode'] = $gameCode;
        }
        if ($productCode) {
            $queryParams['productCode'] = $productCode;
        }
        return $this->apiRequest('GET', '/product', $queryParams);
    }

    public function createTransaction(array $data): array
    {
        $path = '/transaction';
        return $this->apiRequest('POST', $path, [], $data);
    }

    public function checkTransaction(string $transactionId): array
    {
        $path = "/transaction/{$transactionId}";
        return $this->apiRequest('GET', $path);
    }

    public function getBalance(): array
    {
        return $this->apiRequest('GET', '/balance');
    }
}
