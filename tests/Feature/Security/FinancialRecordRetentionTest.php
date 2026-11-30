<?php

namespace Tests\Feature\Security;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 1 — SEC-06: riwayat transaksi tidak ikut hilang saat user/akun/game dihapus.
 */
class FinancialRecordRetentionTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $owner;
    private int $gameId;
    private int $akunId;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('Superuser', 'web');
        $this->owner = User::factory()->create();
        $this->owner->assignRole('Superuser');
        $this->buyer = User::factory()->create();

        $this->gameId = DB::table('kategori_game')->insertGetId(['name' => 'Game', 'code' => 'G1', 'created_at' => now(), 'updated_at' => now()]);
        $this->akunId = DB::table('akun_game')->insertGetId(['game_id' => $this->gameId, 'judul' => 'A', 'status' => 'sold', 'created_at' => now(), 'updated_at' => now()]);
        Transaction::create([
            'akun_game_id' => $this->akunId, 'user_id' => $this->buyer->id, 'transaction_id' => 'INV-1',
            'amount' => 1000, 'status' => 'paid', 'paid_at' => now(),
        ]);
    }

    public function test_database_restricts_deleting_user_with_transactions(): void
    {
        $this->expectException(QueryException::class);
        DB::table('users')->where('id', $this->buyer->id)->delete();
    }

    public function test_staff_management_cannot_delete_buyers_or_staff_with_transactions(): void
    {
        $this->actingAs($this->owner)->withSession(['auth.password_confirmed_at' => time()]);
        $this->deleteJson(route('user.destroy', $this->buyer))->assertNotFound();

        $this->buyer->assignRole(Role::findOrCreate('Joki', 'web'));
        $this->deleteJson(route('user.destroy', $this->buyer))->assertUnprocessable()->assertJsonValidationErrors('staff');
        $this->assertModelExists($this->buyer);
    }

    public function test_customer_cannot_self_delete_with_transactions(): void
    {
        $this->actingAs($this->buyer)->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertNotNull($this->buyer->fresh());
        $this->assertAuthenticated();
    }

    public function test_sold_account_and_its_game_cannot_be_deleted(): void
    {
        $this->actingAs($this->owner)->deleteJson("/jual/my-account/{$this->akunId}")->assertStatus(422);
        $this->actingAs($this->owner)->deleteJson("/game/kategori-game/{$this->gameId}")->assertStatus(422);

        $this->assertSame(1, Transaction::count());
        $this->assertTrue(DB::table('akun_game')->where('id', $this->akunId)->exists());
    }

    public function test_customer_without_transactions_can_still_delete_own_account(): void
    {
        $other = User::factory()->create();

        $this->actingAs($other)->delete('/profile', ['password' => 'password'])->assertRedirect('/');
        $this->assertNull($other->fresh());
    }
}
