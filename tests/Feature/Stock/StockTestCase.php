<?php

namespace Tests\Feature\Stock;

use App\Models\AkunGame;
use App\Models\KategoriAkun;
use App\Models\KategoriGame;
use App\Models\MasterCharacter;
use App\Models\MasterSimpan;
use App\Models\ServerGame;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

abstract class StockTestCase extends TestCase
{
    use RefreshDatabase;

    protected KategoriGame $game;
    protected KategoriAkun $type;
    protected ServerGame $server;
    protected MasterCharacter $character;
    protected MasterSimpan $simpan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->game = KategoriGame::create(['name' => 'Game Uji', 'code' => 'GU', 'is_active' => true]);
        $this->type = KategoriAkun::create(['game_id' => $this->game->id, 'nama_tipe' => 'Utama', 'kode_kategori' => 'UT', 'is_active' => true]);
        $this->server = ServerGame::create(['kategori_game_id' => $this->game->id, 'name' => 'Asia Uji', 'code' => 'AU', 'is_active' => true]);
        $this->character = MasterCharacter::create(['game_id' => $this->game->id, 'name' => 'Pahlawan', 'element' => 'Api', 'rarity' => 5, 'is_active' => true]);
        $this->simpan = MasterSimpan::create(['name' => 'Brankas Uji', 'code' => 'BU', 'is_active' => true]);
    }

    protected function staff(string ...$abilities): User
    {
        $user = User::factory()->create();
        // Admin kini akses penuh (keputusan owner 30-11); uji izin terbatas memakai jabatan khusus.
        $user->assignRole(Role::findOrCreate('Staf Uji Terbatas'));
        foreach ($abilities as $ability) {
            $user->givePermissionTo(Permission::findOrCreate($ability.' jual/my-account'));
        }

        return $user;
    }

    protected function account(array $overrides = []): AkunGame
    {
        $account = AkunGame::create($overrides + $this->payload());
        $account->characters()->attach($this->character);

        return $account->refresh();
    }

    protected function payload(): array
    {
        return [
            'judul' => 'Akun Sampel', 'game_id' => $this->game->id, 'kategori_akun_id' => $this->type->id,
            'server_id' => $this->server->id, 'simpan_id' => $this->simpan->id,
            'harga_beli' => 100000, 'harga_jual' => 150000, 'level' => '70', 'gender' => 'other',
            'tanggal_beli' => '2026-12-01', 'deskripsi' => 'Deskripsi umum.', 'catatan' => 'Catatan staf.',
        ];
    }
}
