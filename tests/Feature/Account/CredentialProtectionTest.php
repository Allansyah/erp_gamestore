<?php

namespace Tests\Feature\Account;

use App\Models\AkunGame;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 1 — SEC-03 / ACC-03: kredensial akun terenkripsi, tidak ikut serialisasi, akses tercatat.
 */
class CredentialProtectionTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'PasswordRahasia#123';

    private function akun(): AkunGame
    {
        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'Game', 'code' => 'G1', 'created_at' => now(), 'updated_at' => now()]);

        return AkunGame::create([
            'game_id' => $gameId, 'judul' => 'Akun', 'harga_jual' => 1000,
            'email' => 'akun@game.test', 'password' => self::SECRET, 'email_password' => 'emailpass',
        ]);
    }

    public function test_credentials_are_encrypted_at_rest(): void
    {
        $akun = $this->akun();
        $raw = DB::table('akun_game')->where('id', $akun->id)->first();

        $this->assertNotSame(self::SECRET, $raw->password);
        $this->assertSame(self::SECRET, Crypt::decryptString($raw->password));
        $this->assertSame(self::SECRET, $akun->fresh()->password);
    }

    public function test_credentials_are_hidden_from_serialization(): void
    {
        $json = $this->akun()->fresh()->toJson();

        $this->assertStringNotContainsString(self::SECRET, $json);
        $this->assertStringNotContainsString('akun@game.test', $json);
    }

    public function test_admin_credential_access_is_logged_without_secret(): void
    {
        Role::create(['name' => 'Superuser', 'guard_name' => 'web']);
        $owner = User::factory()->create();
        $owner->assignRole('Superuser');
        $akun = $this->akun();

        $this->actingAs($owner)->postJson(route('stock.credentials', $akun))
            ->assertOk()->assertJsonPath('password', self::SECRET);

        $log = DB::table('activity_log')->where('log_name', 'kredensial')->first();
        $this->assertNotNull($log);
        $this->assertSame($owner->id, (int) $log->causer_id);
        $this->assertStringNotContainsString(self::SECRET, json_encode($log));
    }
}
