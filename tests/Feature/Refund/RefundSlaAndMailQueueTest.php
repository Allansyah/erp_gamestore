<?php

namespace Tests\Feature\Refund;

use App\Models\RefundRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Support\Notify;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Keputusan owner 2026-11-27: SLA refund (tinjau 24 jam, transfer 2×24 jam setelah disetujui & rekening lengkap)
 * dan email lewat antrean (lonceng tetap langsung).
 */
class RefundSlaAndMailQueueTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $admin;
    private Transaction $tx;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('Superuser', 'web');
        foreach (['read finance/refunds', 'update finance/refunds'] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        Role::findOrCreate('Administrator', 'web')->givePermissionTo(['read finance/refunds', 'update finance/refunds']);
        $this->customer = User::factory()->create();
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Administrator');

        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'ML', 'code' => 'ML', 'created_at' => now(), 'updated_at' => now()]);
        $akunId = DB::table('akun_game')->insertGetId(['game_id' => $gameId, 'judul' => 'A', 'status' => 'sold', 'created_at' => now(), 'updated_at' => now()]);
        $this->tx = Transaction::create(['akun_game_id' => $akunId, 'user_id' => $this->customer->id, 'transaction_id' => 'INV-SLA', 'amount' => 10000, 'status' => 'paid', 'paid_at' => now()]);
    }

    private function refund(array $attrs): RefundRequest
    {
        return RefundRequest::create($attrs + [
            'user_id' => $this->customer->id, 'refundable_type' => Transaction::class, 'refundable_id' => $this->tx->id,
            'amount' => 10000, 'initiated_by' => 'customer',
        ]);
    }

    public function test_deadlines_follow_owner_sla(): void
    {
        $requested = $this->refund(['status' => 'requested']);
        $this->assertEquals($requested->created_at->copy()->addHours(24), $requested->deadline());
        $this->assertFalse($requested->isOverdue());

        // Disetujui tanpa rekening → belum ada batas transfer
        $otherTransaction = $this->tx->replicate();
        $otherTransaction->transaction_id = 'INV-SLA-NO-BANK';
        $otherTransaction->save();
        $noBank = $this->refund([
            'refundable_id' => $otherTransaction->id, 'status' => 'approved', 'reviewed_at' => now()->subDays(5),
        ]);
        $this->assertNull($noBank->deadline());

        // Rekening dilengkapi belakangan → batas 48 jam dihitung dari rekening lengkap
        $noBank->update(['bank_name' => 'BCA', 'account_number' => '123456', 'account_holder' => 'A', 'bank_completed_at' => now()->subHours(10)]);
        $this->assertEquals($noBank->bank_completed_at->copy()->addHours(48)->timestamp, $noBank->deadline()->timestamp);
        $this->assertFalse($noBank->isOverdue());

        $this->travel(39)->hours();
        $this->assertTrue($noBank->fresh()->isOverdue());
        $this->assertTrue($requested->fresh()->isOverdue());
    }

    public function test_overdue_is_flagged_for_admin_and_reminded_once(): void
    {
        $late = $this->refund(['status' => 'requested']);
        $late->forceFill(['created_at' => now()->subHours(30)])->save();

        $this->actingAs($this->admin)->get('/finance/refunds?overdue=1')->assertOk()->assertSee('Lewat batas')->assertSee('INV-SLA');

        $this->artisan('refunds:remind-overdue')->assertSuccessful();
        $this->artisan('refunds:remind-overdue')->assertSuccessful();
        $this->assertSame(1, $this->admin->notifications()->where('data', 'like', '%refund_overdue%')->count(), 'Tidak dobel selama belum dibaca');

        $late->update(['status' => 'rejected']);
        $this->actingAs($this->admin)->get('/finance/refunds?overdue=1')->assertOk()->assertDontSee('INV-SLA');
    }

    public function test_customer_sees_sla_text(): void
    {
        $this->actingAs($this->customer)->get("/refund/ajukan/akun/{$this->tx->id}")->assertOk()->assertSee('maksimal 2×24 jam');
    }

    public function test_email_is_queued_while_bell_notification_is_immediate(): void
    {
        Queue::fake();

        Notify::user($this->customer, new SystemNotification('refund_completed', 'Refund selesai', 'Dana dikirim', null, true));

        $this->assertSame(1, $this->customer->notifications()->count(), 'Lonceng langsung tersimpan');
        Queue::assertPushed(SendQueuedNotifications::class, fn ($job) => $job->channels === ['mail']);
        Queue::assertPushed(SendQueuedNotifications::class, 1);
    }
}
