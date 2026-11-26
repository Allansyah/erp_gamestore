<?php

namespace App\Console\Commands;

use App\Models\DitusiGame;
use App\Services\DitusiService;
use Illuminate\Console\Command;

class SyncDitusiGames extends Command
{
    protected $signature = 'ditusi:sync-games';
    protected $description = 'Sync games from DITUSI API to local database';

    public function handle(DitusiService $ditusi): int
    {
        // TOP-00: tidak ada panggilan API Ditusi selama top-up nonaktif
        if (! config('topup.enabled')) {
            $this->warn('Top-up nonaktif (TOPUP_ENABLED=false). Sync dibatalkan.');
            return self::FAILURE;
        }

        $this->info('Fetching games from DITUSI...');

        try {
            $response = $ditusi->getGames();
        } catch (\Exception $e) {
            $this->error('API Error: ' . $e->getMessage());
            return self::FAILURE;
        }

        if (!isset($response['data']) || !is_array($response['data'])) {
            $this->error('Invalid API response: ' . json_encode($response));
            return self::FAILURE;
        }

        $games = $response['data'];
        $created = 0;
        $updated = 0;

        foreach ($games as $game) {
            $record = DitusiGame::updateOrCreate(
                ['game_code' => $game['gameCode']],
                [
                    'title' => $game['title'],
                    'product_amount' => $game['productAmount'] ?? 0,
                    'user_information' => $game['userInformation'] ?? null,
                    'is_active' => true,
                ]
            );

            $record->wasRecentlyCreated ? $created++ : $updated++;
        }

        $this->info("Done! Created: {$created}, Updated: {$updated}, Total: " . count($games));
        return self::SUCCESS;
    }
}
