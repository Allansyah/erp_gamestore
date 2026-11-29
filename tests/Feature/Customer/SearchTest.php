<?php

namespace Tests\Feature\Customer;

use App\Models\AkunGame;
use App\Models\KategoriGame;
use App\Models\ListJoki;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private KategoriGame $ml;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ml = KategoriGame::create(['name' => 'Mobile Legends', 'code' => 'ML', 'is_active' => 1]);
        KategoriGame::create(['name' => 'Free Fire', 'code' => 'FF', 'is_active' => 1]);
        KategoriGame::create(['name' => 'Game Tersembunyi', 'code' => 'HID', 'is_active' => 0]);

        AkunGame::create(['game_id' => $this->ml->id, 'judul' => 'Akun Sultan Mythic', 'harga_jual' => 100000, 'status' => 'ready', 'password' => 'RAHASIA-JANGAN-TAMPIL']);
        AkunGame::create(['game_id' => $this->ml->id, 'judul' => 'Akun Sultan Terjual', 'harga_jual' => 100000, 'status' => 'sold']);
        ListJoki::create(['game_id' => $this->ml->id, 'judul' => 'Joki Rank Mythic', 'harga' => 50000, 'status' => 'ready', 'is_active' => 1]);
    }

    public function test_search_finds_games_accounts_and_joki(): void
    {
        $this->get('/cari?q=mythic')->assertOk()
            ->assertSee('Akun Sultan Mythic')->assertSee('Joki Rank Mythic')
            ->assertDontSee('Akun Sultan Terjual')->assertDontSee('RAHASIA-JANGAN-TAMPIL');

        // Nama game → game & semua akun/joki game itu
        $this->get('/cari?q=mobile')->assertOk()->assertSee('Mobile Legends')->assertSee('Akun Sultan Mythic');
    }

    public function test_inactive_game_and_short_or_empty_query(): void
    {
        $this->get('/cari?q=tersembunyi')->assertOk()->assertDontSee('Game Tersembunyi');
        $this->get('/cari?q=a')->assertOk()->assertDontSee('Akun Sultan Mythic');
        $this->get('/cari')->assertOk();
    }

    public function test_wildcards_are_literal_and_input_is_escaped(): void
    {
        $this->get('/cari?q=%25%25')->assertOk()->assertDontSee('Akun Sultan Mythic');
        $this->get('/cari?q=' . urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
