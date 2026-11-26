<?php

namespace Tests\Feature\Payment;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 1 — PAY-06: refund manual terpisah dari failed/expired, hanya admin berizin, tercatat.
 */
class RefundTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Transaction $tx;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'Superuser', 'guard_name' => 'web']);
        Role::create(['name' => 'Administrator', 'guard_name' => 'web']);
        Permission::create(['name' => 'read finance', 'guard_name' => 'web']);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('Superuser');

        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'Game', 'code' => 'G1', 'created_at' => now(), 'updated_at' => now()]);
        $akunId = DB::table('akun_game')->insertGetId(['game_id' => $gameId, 'judul' => 'A', 'status' => 'sold', 'created_at' => now(), 'updated_at' => now()]);
        $this->tx = Transaction::create([
            'akun_game_id' => $akunId, 'user_id' => User::factory()->create()->id, 'transaction_id' => 'INV-1',
            'amount' => 50000, 'paid_amount' => 50000, 'status' => 'paid', 'paid_at' => now(),
        ]);
    }

    public function test_full_refund_flow_requires_reference_and_is_logged(): void
    {
        $this->actingAs($this->owner)->postJson("/finance/refund/{$this->tx->id}/request", [
            'refund_amount' => 50000, 'refund_reason' => 'Akun ditarik pemilik lama',
        ])->assertOk();
        $this->assertSame('refund_pending', $this->tx->fresh()->status);

        // Tidak bisa refunded tanpa referensi bukti
        $this->actingAs($this->owner)->postJson("/finance/refund/{$this->tx->id}/confirm", [])->assertStatus(422);
        $this->assertSame('refund_pending', $this->tx->fresh()->status);

        $this->actingAs($this->owner)->postJson("/finance/refund/{$this->tx->id}/confirm", ['refund_reference' => 'TRF-123'])->assertOk();

        $tx = $this->tx->fresh();
        $this->assertSame('refunded', $tx->status);
        $this->assertSame('TRF-123', $tx->refund_reference);
        $this->assertSame($this->owner->id, $tx->refunded_by);
        $this->assertSame(2, DB::table('activity_log')->where('log_name', 'refund')->where('subject_type', Transaction::class)->count());

        // Jalur Finance lama ikut mencatat & menutup pengajuan refund (menu Finance › Refund)
        $request = \App\Models\RefundRequest::firstOrFail();
        $this->assertSame('completed', $request->status);
        $this->assertSame('TRF-123', $request->transfer_reference);
    }

    public function test_refund_amount_cannot_exceed_paid_amount(): void
    {
        $this->actingAs($this->owner)->postJson("/finance/refund/{$this->tx->id}/request", [
            'refund_amount' => 999999, 'refund_reason' => 'x',
        ])->assertStatus(422);

        $this->assertSame('paid', $this->tx->fresh()->status);
    }

    public function test_cancelled_refund_returns_to_review(): void
    {
        $this->actingAs($this->owner)->postJson("/finance/refund/{$this->tx->id}/request", ['refund_amount' => 1000, 'refund_reason' => 'x']);
        $this->actingAs($this->owner)->postJson("/finance/refund/{$this->tx->id}/cancel")->assertOk();

        $this->assertSame('exception', $this->tx->fresh()->status);
    }

    public function test_cannot_refund_unpaid_transaction(): void
    {
        $this->tx->update(['status' => 'expired']);

        $this->actingAs($this->owner)->postJson("/finance/refund/{$this->tx->id}/request", ['refund_amount' => 1000, 'refund_reason' => 'x'])
            ->assertStatus(422);
    }

    public function test_staff_without_update_finance_and_customers_are_forbidden(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrator');
        $admin->givePermissionTo('read finance');

        $this->actingAs($admin)->postJson("/finance/refund/{$this->tx->id}/request", ['refund_amount' => 1000, 'refund_reason' => 'x'])
            ->assertForbidden();
        $this->actingAs(User::factory()->create())->postJson("/finance/refund/{$this->tx->id}/confirm", ['refund_reference' => 'x'])
            ->assertForbidden();

        $this->assertSame('paid', $this->tx->fresh()->status);
    }

    public function test_refunded_transaction_is_excluded_from_paid_revenue(): void
    {
        $this->tx->update(['status' => 'refunded']);

        $this->assertSame(0, (int) Transaction::where('status', 'paid')->sum('amount'));
    }

    public function test_finance_list_escapes_customer_name(): void
    {
        $this->tx->user->update(['name' => '<script>alert(1)</script>']);

        $response = $this->actingAs($this->owner)->getJson('/finance?draw=1&start=0&length=10', ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertOk();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $response->getContent());
        $this->assertStringContainsString('&lt;script&gt;', $response->json('data.0.buyer'));
    }
}
