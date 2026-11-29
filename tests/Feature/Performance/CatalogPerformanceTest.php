<?php

namespace Tests\Feature\Performance;

use App\Models\KategoriGame;
use App\Models\ListJoki;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private int $mlGameId;

    private int $readyAccountId;

    protected function setUp(): void
    {
        parent::setUp();

        $ml = KategoriGame::create(['name' => 'Mobile Legends', 'code' => 'ML', 'is_active' => 1]);
        $ff = KategoriGame::create(['name' => 'Free Fire', 'code' => 'FF', 'is_active' => 1]);
        $gi = KategoriGame::create(['name' => 'Genshin Impact', 'code' => 'GI', 'is_active' => 1]);

        $this->mlGameId = $ml->id;
        $otherGameIds = [$ff->id, $gi->id];
        $now = now()->format('Y-m-d H:i:s');

        // 1.200 akun: 6 batch × 200 baris, tanpa event model (cepat).
        for ($batch = 0; $batch < 6; $batch++) {
            $rows = [];
            $start = $batch * 200 + 1;

            for ($i = $start; $i < $start + 200; $i++) {
                if ($i % 5 === 0) {
                    $status = 'sold';
                } elseif ($i % 7 === 0) {
                    $status = 'pending';
                } else {
                    $status = 'ready';
                }

                $rows[] = [
                    // 12 akun ML pertama memuat akun pending agar /games/ML menampilkan labelnya.
                    'game_id' => $i <= 12 ? $this->mlGameId : $otherGameIds[($i - 13) % 2],
                    'judul' => 'Akun PERF ' . $i,
                    'unique_code' => 'PERF-' . $i,
                    'harga_jual' => 10000 + $i,
                    'status' => $status,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('akun_game')->insert($rows);
        }

        $this->readyAccountId = (int) DB::table('akun_game')
            ->where('unique_code', 'PERF-1')
            ->value('id');

        // Tagihan aktif untuk 3 akun pending pertama (jangan sampai ter-expire saat halaman dibuka).
        $user = User::factory()->create();
        $transactions = [];

        foreach (['PERF-7', 'PERF-14', 'PERF-21'] as $index => $uniqueCode) {
            $transactions[] = [
                'akun_game_id' => (int) DB::table('akun_game')->where('unique_code', $uniqueCode)->value('id'),
                'user_id' => $user->id,
                'transaction_id' => 'PERF-TRX-' . ($index + 1),
                'amount' => 10000,
                'currency' => 'IDR',
                'status' => 'pending',
                'expired_at' => now()->addMinutes(5),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('transactions')->insert($transactions);

        for ($i = 1; $i <= 5; $i++) {
            ListJoki::create([
                'game_id' => $otherGameIds[$i % 2],
                'judul' => 'Joki PERF ' . $i,
                'harga' => 50000,
                'status' => 'ready',
                'is_active' => 1,
            ]);
        }
    }

    private function queryCount(callable $fn): int
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $fn();

        return count(DB::getQueryLog());
    }

    public function test_public_pages_stay_within_query_budget(): void
    {
        $urls = [
            '/',
            '/accounts',
            '/accounts?page=5',
            '/games/ML',
            '/games/ML/filter?sort=termurah',
            '/cari?q=PERF',
            '/account/' . $this->readyAccountId,
        ];

        foreach ($urls as $url) {
            $count = $this->queryCount(fn () => $this->get($url)->assertOk());

            $this->assertLessThanOrEqual(15, $count, "Terlalu banyak query di $url: $count");
        }
    }

    public function test_catalog_does_not_write_to_database(): void
    {
        $count = $this->queryCount(fn () => $this->get('/accounts')->assertOk());

        $this->assertGreaterThan(0, $count);

        foreach (DB::getQueryLog() as $query) {
            $this->assertSame(
                0,
                preg_match('/^\s*(update|insert)\b/i', (string) $query['query']),
                "Query tulis terdeteksi di /accounts: {$query['query']}"
            );
        }
    }

    public function test_pending_account_shown_with_label_in_catalog(): void
    {
        $this->get('/games/ML')->assertOk()->assertSee('Sedang dibeli');
    }

    public function test_payment_window_is_five_minutes(): void
    {
        $this->assertSame(5, \App\Http\Controllers\PaymentController::PAYMENT_TIMEOUT_MINUTES);
        $this->assertSame(5, \App\Models\JokiOrder::PAYMENT_TIMEOUT_MINUTES);
    }
}
