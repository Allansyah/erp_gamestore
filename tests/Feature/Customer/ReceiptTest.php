<?php

namespace Tests\Feature\Customer;

use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Bukti pembelian: hanya order lunas, hanya pemilik/staf berizin, tanpa kredensial akun game.
 */
class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'RAHASIA-NOTA-123';

    private function akunId(): int
    {
        $gameId = DB::table('kategori_game')->where('code', 'NOTA')->value('id')
            ?? DB::table('kategori_game')->insertGetId(['name' => 'Game Nota', 'code' => 'NOTA', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('akun_game')->insertGetId([
            'game_id' => $gameId,
            'judul' => 'Akun Nota',
            'email' => Crypt::encryptString('akun-nota@game.test'),
            'password' => Crypt::encryptString(self::SECRET),
            'email_password' => Crypt::encryptString(self::SECRET),
            'status' => 'sold',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function transaction(User $buyer, string $reference, string $status = 'paid'): Transaction
    {
        return Transaction::create([
            'akun_game_id' => $this->akunId(),
            'user_id' => $buyer->id,
            'transaction_id' => $reference,
            'xendit_invoice_id' => 'inv_' . strtolower($reference),
            'amount' => 100000,
            'paid_amount' => 100000,
            'payment_method' => 'BCA',
            'status' => $status,
            'paid_at' => $status === 'paid' ? now() : null,
        ]);
    }

    private function jokiServiceId(): int
    {
        $gameId = DB::table('kategori_game')->where('code', 'ML')->value('id')
            ?? DB::table('kategori_game')->insertGetId(['name' => 'ML', 'code' => 'ML', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('list_jokis')->insertGetId([
            'game_id' => $gameId, 'judul' => 'Joki Nota', 'harga' => 100000,
            'status' => 'ready', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_owner_can_open_paid_account_receipt_without_game_credentials(): void
    {
        $buyer = User::factory()->create();
        $tx = $this->transaction($buyer, 'INV-NOTA-1');

        $this->actingAs($buyer)->get(route('receipts.show', ['akun', $tx->id]))
            ->assertOk()
            ->assertSee('INV-NOTA-1')
            ->assertSee('LUNAS')
            ->assertSee('Rp 100.000')
            ->assertDontSee(self::SECRET);
    }

    public function test_other_user_pending_and_unknown_kind_are_rejected(): void
    {
        $buyer = User::factory()->create();
        $paid = $this->transaction($buyer, 'INV-NOTA-2');
        $pending = $this->transaction($buyer, 'INV-NOTA-3', 'pending');

        $this->actingAs(User::factory()->create())
            ->get(route('receipts.show', ['akun', $paid->id]))->assertForbidden();

        $this->actingAs($buyer)
            ->get(route('receipts.show', ['akun', $pending->id]))->assertNotFound();

        $this->actingAs($buyer)
            ->get('/pesanan/xyz/' . $paid->id . '/nota')->assertNotFound();
    }

    public function test_owner_can_open_paid_joki_receipt(): void
    {
        $buyer = User::factory()->create();
        $order = JokiOrder::create([
            'order_number' => 'JOKI-NOTA-1',
            'user_id' => $buyer->id,
            'list_joki_id' => $this->jokiServiceId(),
            'service_snapshot' => ['judul' => 'Joki Nota', 'game' => 'ML'],
            'game_user_id' => 'player-1',
            'amount' => 100000,
            'paid_amount' => 100000,
            'payment_status' => 'paid',
            'status' => 'queued',
            'paid_at' => now(),
        ]);

        $this->actingAs($buyer)->get(route('receipts.show', ['joki', $order->id]))
            ->assertOk()
            ->assertSee('JOKI-NOTA-1')
            ->assertSee('Jasa Joki');
    }

    public function test_staff_with_read_finance_can_open_another_buyers_receipt(): void
    {
        Permission::findOrCreate('read finance', 'web');
        $staff = User::factory()->create();
        $staff->givePermissionTo('read finance');

        $tx = $this->transaction(User::factory()->create(), 'INV-NOTA-STAFF');

        $this->actingAs($staff)->get(route('receipts.show', ['akun', $tx->id]))
            ->assertOk()
            ->assertSee('INV-NOTA-STAFF')
            ->assertDontSee(self::SECRET);
    }
}
