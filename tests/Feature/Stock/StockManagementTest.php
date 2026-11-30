<?php

namespace Tests\Feature\Stock;

use App\Models\AkunGame;
use App\Models\KategoriAkun;
use App\Models\KategoriGame;
use App\Models\MasterCharacter;
use App\Models\ServerGame;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StockManagementTest extends StockTestCase
{
    public function test_form_and_update_use_only_the_validated_stock_fields(): void
    {
        $this->actingAs($this->staff('create', 'update'));
        Storage::fake('public');

        $forged = ['status' => 'sold', 'sold_at' => '2026-11-30', 'unique_code' => 'FORGED',
            'quarantined_at' => '2026-11-30', 'is_rated' => 1];
        $result = $this->postJson(route('my-account.store'), $this->payload() + $forged + [
            'image' => UploadedFile::fake()->image('foto.png'), 'add_another' => 1, 'character_ids' => [$this->character->id],
        ])->assertOk()->assertJsonPath('add_another', true)->assertSessionHas('success');

        $account = AkunGame::findOrFail($result->json('id'));
        $this->assertSame('ready', $account->status);
        $this->assertNull($account->sold_at);
        $this->assertNull($account->quarantined_at);
        $this->assertFalse($account->is_rated);
        $this->assertNotSame('FORGED', $account->unique_code);
        $this->assertSame([$this->character->id], $account->characters()->pluck('master_character.id')->all());
        Storage::disk('public')->assertExists('master-akun/'.$account->image);

        $this->patchJson(route('my-account.update', $account), $forged + ['judul' => 'Judul baru', 'is_active' => 1, 'character_ids' => []])
            ->assertOk();
        $account->refresh();
        $this->assertTrue($account->is_active);
        $this->assertSame('Judul baru', $account->judul);
        $this->assertSame('ready', $account->status);
        $this->assertNull($account->sold_at);
        $this->assertNotSame('FORGED', $account->unique_code);
        $this->assertCount(0, $account->characters);
    }

    public function test_invalid_prices_fields_and_cross_game_references_are_rejected(): void
    {
        $this->actingAs($this->staff('create', 'update'));
        $another = KategoriGame::create(['name' => 'Game lain', 'code' => 'GL', 'is_active' => true]);
        $type = KategoriAkun::create(['game_id' => $another->id, 'nama_tipe' => 'Rival', 'kode_kategori' => 'RIV']);
        $server = ServerGame::create(['kategori_game_id' => $another->id, 'name' => 'Europe', 'code' => 'EU']);
        $character = MasterCharacter::create(['game_id' => $another->id, 'name' => 'Lawan', 'element' => 'Api', 'rarity' => 4]);
        $payload = array_replace($this->payload(), [
            'kategori_akun_id' => $type->id, 'server_id' => $server->id, 'character_ids' => [$character->id],
            'simpan_id' => 9999, 'harga_beli' => -1, 'harga_jual' => '1.5',
            'gender' => 'unknown', 'level' => ['70'], 'tanggal_beli' => '2026-02-30',
            'judul' => str_repeat('a', 256), 'deskripsi' => str_repeat('x', 5001), 'catatan' => str_repeat('x', 5001),
        ]);
        $this->postJson(route('my-account.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors([
            'kategori_akun_id', 'server_id', 'character_ids.0', 'simpan_id', 'harga_beli', 'harga_jual',
            'level', 'gender', 'tanggal_beli', 'judul', 'deskripsi', 'catatan',
        ]);
        $account = $this->account();
        $this->patchJson(route('my-account.update', $account), [
            'server_id' => $server->id, 'harga_beli' => true, 'harga_jual' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors(['server_id', 'harga_beli', 'harga_jual']);

        $this->game->update(['is_active' => false]);
        $this->postJson(route('my-account.store'), $this->payload())->assertJsonValidationErrors('game_id');
        $this->patchJson(route('my-account.update', $account), ['is_active' => 0])->assertOk();
    }

    public function test_validation_feedback_does_not_flash_login_inputs(): void
    {
        $this->actingAs($this->staff('create'));
        $this->from(route('my-account.index'))->post(route('my-account.store'), [
            'email' => 'fake@example.test',
            'password' => 'FakeLoginPass123',
            'email_password' => 'FakeEmailPass123',
        ])->assertRedirect(route('my-account.index'))->assertSessionHas('error')
            ->assertSessionHasErrors(['judul', 'game_id', 'harga_beli', 'harga_jual'])
            ->assertSessionMissing('_old_input');
    }

    public function test_edit_masks_credentials_and_reveal_requires_update_with_audit_and_throttle(): void
    {
        $account = $this->account(['email' => 'abcdef@gmail.test', 'password' => 'FakeLoginPass123', 'email_password' => 'FakeEmailPass123']);
        $this->actingAs($this->staff('read'))->postJson(route('stock.credentials', $account))->assertForbidden();
        $this->getJson('/jual/my-account/'.$account->id)->assertMethodNotAllowed();
        $operator = $this->staff('read', 'update');

        $this->actingAs($operator)->getJson(route('my-account.edit', $account))
            ->assertOk()->assertJsonMissingPath('email')->assertJsonMissingPath('password')->assertJsonMissingPath('email_password')
            ->assertJsonPath('email_masked', 'ab***@gm***.test')->assertJsonPath('has_email', true)->assertJsonPath('has_password', true);
        $this->assertDatabaseMissing('activity_log', ['log_name' => 'kredensial']);

        $this->patchJson(route('my-account.update', $account), ['email' => '', 'password' => '', 'email_password' => ''])->assertOk();
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->postJson(route('stock.credentials', $account))->assertOk()
                ->assertJsonPath('email', 'abcdef@gmail.test')->assertJsonPath('password', 'FakeLoginPass123')
                ->assertJsonPath('email_password', 'FakeEmailPass123');
        }
        $this->postJson(route('stock.credentials', $account))->assertTooManyRequests();
        $logs = DB::table('activity_log')->where('log_name', 'kredensial')->get();
        $this->assertCount(20, $logs);
        $this->assertSame($operator->id, (int) $logs->first()->causer_id);
        $this->assertSame($account->id, (int) $logs->first()->subject_id);
        $this->assertSame('admin membuka kredensial', $logs->first()->description);
        $this->assertStringNotContainsString('Fake', $logs->toJson());
        $this->assertStringNotContainsString('abcdef', $logs->toJson());
    }

    public function test_locked_stock_rejects_credential_and_price_changes_but_can_be_hidden(): void
    {
        $this->actingAs($this->staff('update', 'delete'));
        foreach ([['status' => 'sold'], ['status' => 'pending'], ['quarantined_at' => now()]] as $status) {
            $account = $this->account($status + ['password' => 'OriginalPass123']);
            $url = route('my-account.update', $account);
            $this->patchJson($url, ['password' => 'ReplacementPass123'])->assertJsonValidationErrors('password');
            $this->patchJson($url, ['harga_jual' => 200000])->assertJsonValidationErrors('harga_jual');
            $this->patchJson($url, ['is_active' => 0, 'password' => ''])->assertOk();
            $this->deleteJson(route('my-account.destroy', $account))->assertUnprocessable();
            $this->assertSame('OriginalPass123', $account->fresh()->password);
            $this->assertFalse($account->fresh()->is_active);
        }

        $archivable = $this->account();
        $this->deleteJson(route('my-account.destroy', $archivable))->assertOk();
        $this->assertSoftDeleted($archivable);
        $this->assertDatabaseHas('akun_game_character', ['akun_game_id' => $archivable->id]);
    }

    public function test_duplicate_copies_catalog_details_into_a_blind_draft_and_options_exclude_other_games(): void
    {
        $this->actingAs($this->staff('read', 'create', 'update'));
        $source = $this->account(['status' => 'sold', 'sold_at' => now(), 'email' => 'sample@example.test',
            'password' => 'FakeLoginPass123', 'image' => 'source.png']);
        $copy = AkunGame::findOrFail($this->postJson(route('stock.duplicate', $source))->assertOk()->json('id'));
        $this->assertSame('ready', $copy->status);
        $this->assertFalse($copy->is_active);
        $this->assertNotSame($source->unique_code, $copy->unique_code);
        $this->assertSame($source->deskripsi, $copy->deskripsi);
        $this->assertSame($source->harga_jual, $copy->harga_jual);
        $this->assertSame([$this->character->id], $copy->characters()->pluck('master_character.id')->all());
        $this->assertFalse(AkunGame::forCatalog()->whereKey($copy->id)->exists());
        foreach (['email', 'password', 'email_password', 'image', 'sold_at', 'simpan_id', 'catatan'] as $field) {
            $this->assertNull($copy->$field);
        }

        $another = KategoriGame::create(['name' => 'Game lain', 'code' => 'GL', 'is_active' => true]);
        ServerGame::create(['kategori_game_id' => $another->id, 'name' => 'Europe', 'code' => 'EU']);
        MasterCharacter::create(['game_id' => $this->game->id, 'name' => 'Arsip', 'element' => 'Api', 'rarity' => 5, 'is_active' => false]);
        $this->getJson(route('stock.options', $this->game))->assertOk()
            ->assertJsonCount(1, 'types')->assertJsonCount(1, 'servers')->assertJsonCount(1, 'characters')
            ->assertJsonPath('servers.0.id', $this->server->id)->assertJsonPath('characters.0.id', $this->character->id);
    }

    public function test_filters_intersect_and_summary_counts_quarantine_separately(): void
    {
        $this->actingAs($this->staff('read'));
        $this->account(['status' => 'sold', 'quarantined_at' => now(), 'is_active' => false, 'judul' => 'Karantina contoh']);
        $this->account(['status' => 'sold', 'is_active' => false, 'judul' => 'Terjual contoh']);
        $this->account(['status' => 'pending', 'judul' => 'Pesanan contoh']);
        $this->account(['judul' => 'Siap contoh']);
        $this->account(['judul' => 'Siap mahal', 'harga_jual' => 170000, 'is_active' => false]);
        $url = route('my-account.index', [
            'status' => 'quarantine', 'game_id' => $this->game->id, 'server_id' => $this->server->id,
            'is_active' => 0, 'harga_min' => 140000, 'harga_max' => 150000,
            'search' => ['value' => 'Karantina'],
            'columns' => [
                ['data' => 'unique_code', 'name' => 'unique_code', 'searchable' => 'true'],
                ['data' => 'judul_display', 'name' => 'judul', 'searchable' => 'true'],
            ],
        ]);
        $this->getJson($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.judul_display', 'Karantina contoh')
            ->assertJsonPath('data.0.location', 'Brankas Uji')->assertJsonPath('summary.ready', 2)
            ->assertJsonPath('summary.pending', 1)->assertJsonPath('summary.sold', 1)
            ->assertJsonPath('summary.quarantine', 1)->assertJsonPath('summary.ready_value', '320000');
        $this->get(route('my-account.index'))->assertOk()->assertSee('Nilai stok siap')->assertSee('Lokasi penyimpanan');
    }
}
