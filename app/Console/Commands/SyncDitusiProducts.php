<?php

namespace App\Console\Commands;

use App\Models\DitusiProduct;
use App\Services\DitusiService;
use Illuminate\Console\Command;

class SyncDitusiProducts extends Command
{
    protected $signature = 'ditusi:sync-products {--game-code=}';
    protected $description = 'Sync products from DITUSI API to local database';

    public function handle(DitusiService $ditusi): int
    {
        // TOP-00: tidak ada panggilan API Ditusi selama top-up nonaktif
        if (! config('topup.enabled')) {
            $this->warn('Top-up nonaktif (TOPUP_ENABLED=false). Sync dibatalkan.');
            return self::FAILURE;
        }

        $gameCode = $this->option('game-code');
        $this->info('Fetching products from DITUSI...');

        try {
            $response = $ditusi->getProducts($gameCode);
        } catch (\Exception $e) {
            $this->error('API Error: ' . $e->getMessage());
            return self::FAILURE;
        }

        if (!isset($response['data']) || !is_array($response['data'])) {
            $this->error('Invalid API response: ' . json_encode($response));
            return self::FAILURE;
        }

        $products = $response['data'];
        $created = 0;
        $updated = 0;

        foreach ($products as $product) {
            $record = DitusiProduct::updateOrCreate(
                ['product_code' => $product['code']],
                [
                    'game_name' => $product['game_name'],
                    'game_code' => $gameCode ?? '',
                    'name' => $product['name'],
                    'description' => $product['description'] ?? null,
                    'price' => $product['price'],
                    'in_game_currency' => $product['inGameCurrency'] ?? null,
                    'status' => $product['status'] ?? 'available',
                    'region' => $product['region'] ?? null,
                    'is_active' => true,
                ]
            );

            $record->wasRecentlyCreated ? $created++ : $updated++;
        }

        $this->info("Done! Created: {$created}, Updated: {$updated}, Total: " . count($products));
        return self::SUCCESS;
    }
}
