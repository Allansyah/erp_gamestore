<?php

namespace Tests\Feature\Payment;

use App\Models\RefundRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Finance\FinanceMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
        Storage::fake('local');
        $this->actingAs($this->owner)->postJson(route('admin.refunds.initiate', $this->tx), [
            'reason' => 'Akun ditarik pemilik lama',
        ])->assertOk();
        $this->assertSame('refund_pending', $this->tx->fresh()->status);

        $refund = RefundRequest::firstOrFail();
        $this->post(route('admin.refunds.bank', $refund), [
            'bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => 'Pembeli',
        ])->assertSessionHas('success');
        $this->post(route('admin.refunds.claim', $refund))->assertSessionHas('success');
        $this->postJson(route('admin.refunds.complete', $refund), [])->assertUnprocessable()
            ->assertJsonValidationErrors(['transfer_reference', 'proof']);
        $this->assertSame('refund_pending', $this->tx->fresh()->status);

        $this->post(route('admin.refunds.complete', $refund), [
            'transfer_reference' => 'TRF-123', 'proof' => UploadedFile::fake()->image('transfer.png'),
        ])->assertSessionHas('success');

        $tx = $this->tx->fresh();
        $this->assertSame('refunded', $tx->status);
        $this->assertSame('TRF-123', $tx->refund_reference);
        $this->assertSame($this->owner->id, $tx->refunded_by);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'refund', 'subject_type' => RefundRequest::class, 'subject_id' => $refund->id, 'event' => 'updated',
        ]);
        $this->assertSame('completed', $refund->fresh()->status);
        $this->assertSame('TRF-123', $refund->fresh()->transfer_reference);
    }

    public function test_refund_initiation_validates_reason_and_uses_paid_amount(): void
    {
        $url = route('admin.refunds.initiate', $this->tx);
        $this->actingAs($this->owner)->postJson($url, ['reason' => 'pendek'])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->assertSame('paid', $this->tx->fresh()->status);

        $this->postJson($url, ['reason' => 'Akun tidak bisa digunakan', 'refund_amount' => 999999])->assertOk();
        $this->assertSame(50000, $this->tx->fresh()->refund_amount);
    }

    public function test_cannot_refund_unpaid_transaction(): void
    {
        $this->tx->update(['status' => 'expired']);

        $this->actingAs($this->owner)->postJson(route('admin.refunds.initiate', $this->tx), ['reason' => 'Alasan refund cukup panjang'])
            ->assertUnprocessable();
    }

    public function test_staff_with_legacy_update_finance_permission_and_customers_are_forbidden(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrator');
        $admin->givePermissionTo(Permission::findOrCreate('update finance', 'web'));

        $url = route('admin.refunds.initiate', $this->tx);
        $this->actingAs($admin)->postJson($url, ['reason' => 'Alasan refund cukup panjang'])->assertForbidden();
        $this->actingAs(User::factory()->create())->postJson($url, ['reason' => 'Alasan refund cukup panjang'])->assertForbidden();
        $this->assertSame('paid', $this->tx->fresh()->status);
    }

    public function test_refunded_transaction_still_counts_toward_gross_revenue(): void
    {
        $this->tx->update(['status' => 'refunded', 'refund_amount' => 50000, 'refunded_at' => now()]);

        $line = app(FinanceMetrics::class)->overview(now(), now())['akun'];
        $this->assertSame(50000, $line['gross']);
        $this->assertSame(50000, $line['refund']);
        $this->assertSame(0, $line['net']);
    }

    public function test_finance_page_links_to_the_refund_module_and_uses_the_new_form_route(): void
    {
        $this->actingAs($this->owner)->get(route('finance.index'))
            ->assertOk()->assertSee(route('admin.refunds.index'), false)
            ->assertSee(route('admin.refunds.initiate', '__ID__'), false)
            ->assertDontSee('refund-action', false);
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
