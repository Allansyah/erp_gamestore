<?php

namespace Tests\Feature\Customer;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pencarian di halaman "Pesanan Saya": hanya pesanan milik sendiri yang cocok.
 */
class OrderSearchCustomerTest extends TestCase
{
    use RefreshDatabase;

    private function akunId(string $judul): int
    {
        $gameId = DB::table('kategori_game')->where('code', 'ML')->value('id')
            ?? DB::table('kategori_game')->insertGetId(['name' => 'ML', 'code' => 'ML', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('akun_game')->insertGetId([
            'game_id' => $gameId, 'judul' => $judul, 'status' => 'sold',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_search_only_shows_matching_orders_of_the_logged_in_buyer(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        Transaction::create([
            'akun_game_id' => $this->akunId('Akun AAA'),
            'user_id' => $me->id,
            'transaction_id' => 'INV-AAA',
            'amount' => 100000,
            'status' => 'paid',
        ]);
        Transaction::create([
            'akun_game_id' => $this->akunId('Akun BBB'),
            'user_id' => $me->id,
            'transaction_id' => 'INV-BBB',
            'amount' => 100000,
            'status' => 'paid',
        ]);
        Transaction::create([
            'akun_game_id' => $this->akunId('Akun OTHER'),
            'user_id' => $other->id,
            'transaction_id' => 'INV-AAA-OTHER',
            'amount' => 100000,
            'status' => 'paid',
        ]);

        $this->actingAs($me)->get('/pesanan-saya?jenis=akun&q=AAA')
            ->assertOk()
            ->assertSee('INV-AAA')
            ->assertDontSee('INV-BBB')
            ->assertDontSee('INV-AAA-OTHER');
    }
}
