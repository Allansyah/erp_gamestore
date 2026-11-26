<?php

namespace Tests\Feature\Joki;

use App\Models\JokiOrder;
use App\Models\JokiViolation;
use App\Models\JokiViolationRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Keputusan owner 2026-11-27: indikator pelanggaran bisa diatur, notifikasi ke Superuser & Administrator,
 * ban manual oleh kedua role. Penjoki tidak bisa mengakses fitur ini.
 */
class JokiViolationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $owner;
    private User $joki;
    private User $customer;
    private int $serviceId;
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('Customer', 'web');
        Role::findOrCreate('Superuser', 'web');
        foreach (['read joki/violations', 'update joki/violations', 'read joki/orders', 'update joki/orders'] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        Role::findOrCreate('Administrator', 'web')->givePermissionTo(['read joki/violations', 'update joki/violations', 'read joki/orders', 'update joki/orders']);

        $this->admin = User::factory()->create(['name' => 'Admin']);
        $this->admin->assignRole('Administrator');
        $this->owner = User::factory()->create(['name' => 'Owner']);
        $this->owner->assignRole('Superuser');
        $this->joki = User::factory()->create(['name' => 'Penjoki Nakal']);
        $this->joki->assignRole('Joki');
        $this->customer = User::factory()->create();

        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'ML', 'code' => 'ML', 'created_at' => now(), 'updated_at' => now()]);
        $this->serviceId = DB::table('list_jokis')->insertGetId([
            'game_id' => $gameId, 'judul' => 'Joki', 'harga' => 50000, 'status' => 'ready', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function order(string $status, ?int $worker = null): JokiOrder
    {
        $this->seq++;

        return JokiOrder::create([
            'order_number' => "JOKI-V{$this->seq}", 'user_id' => $this->customer->id, 'list_joki_id' => $this->serviceId,
            'service_snapshot' => ['judul' => 'Joki'], 'game_user_id' => 'x', 'amount' => 50000, 'paid_amount' => 50000,
            'payment_status' => 'paid', 'status' => $status, 'assigned_user_id' => $worker ?? $this->joki->id,
        ]);
    }

    private function dispute(): void
    {
        $order = $this->order('awaiting_confirmation');
        $order->update(['awaiting_confirmation_at' => now()]);
        $this->actingAs($this->customer)->post("/pesanan-joki/{$order->id}/komplain", ['reason' => 'Belum sesuai target rank'])->assertSessionHas('success');
    }

    public function test_default_rules_are_seeded(): void
    {
        $this->assertSame(['release', 'dispute'], JokiViolationRule::orderBy('id')->pluck('event_type')->all());
    }

    public function test_repeated_disputes_create_violation_and_notify_both_roles_once(): void
    {
        $this->dispute();
        $this->dispute();
        $this->assertSame(0, JokiViolation::count());

        $this->dispute();
        $violation = JokiViolation::firstOrFail();
        $this->assertSame($this->joki->id, $violation->user_id);
        $this->assertSame('auto', $violation->source);
        $this->assertSame(1, $this->violationNotices($this->admin));
        $this->assertSame(1, $this->violationNotices($this->owner));
        $this->assertSame(0, $this->violationNotices($this->joki));
        $this->assertFalse($this->joki->fresh()->isJokiBanned(), 'Tidak ada ban otomatis');

        // Komplain ke-4 dalam periode yang sama tidak membuat catatan/notifikasi ganda
        $this->dispute();
        $this->assertSame(1, JokiViolation::count());
        $this->assertSame(1, $this->violationNotices($this->admin));
    }

    private function violationNotices(User $user): int
    {
        return $user->notifications()->where('data', 'like', '%"kind":"joki_violation"%')->count();
    }

    public function test_rules_are_customizable_by_managers(): void
    {
        $rule = JokiViolationRule::where('event_type', 'dispute')->firstOrFail();
        $this->actingAs($this->admin)->put("/joki/violations/rules/{$rule->id}", [
            'name' => 'Komplain beruntun', 'event_type' => 'dispute', 'threshold' => 1, 'window_days' => 7, 'is_active' => '1',
        ])->assertSessionHas('success');

        $this->dispute();
        $this->assertSame(1, JokiViolation::count());

        // Aturan baru: kerjakan ulang 1x
        $this->actingAs($this->owner)->post('/joki/violations/rules', ['name' => 'Kerja ulang', 'event_type' => 'rework', 'threshold' => 1, 'window_days' => 30])
            ->assertSessionHas('success');
        $order = $this->order('awaiting_confirmation');
        $this->actingAs($this->admin)->post("/joki/orders/{$order->id}/rework", ['note' => 'Bintang kurang satu'])->assertSessionHas('success');
        $this->assertSame(2, JokiViolation::count());

        // Nonaktifkan aturan → tidak menghitung lagi
        $this->actingAs($this->admin)->put("/joki/violations/rules/{$rule->id}", [
            'name' => 'Komplain beruntun', 'event_type' => 'dispute', 'threshold' => 1, 'window_days' => 7,
        ]);
        $this->assertFalse($rule->fresh()->is_active);
    }

    public function test_joki_and_customer_cannot_access_violation_features(): void
    {
        $this->actingAs($this->joki)->get('/joki/violations')->assertForbidden();
        $this->actingAs($this->joki)->post("/joki/violations/users/{$this->joki->id}/unban", ['reason' => 'cabut sendiri'])->assertForbidden();
        $this->actingAs($this->joki)->post('/joki/violations/rules', ['name' => 'x', 'event_type' => 'release', 'threshold' => 99, 'window_days' => 1])->assertForbidden();
        $this->actingAs($this->customer)->get('/joki/violations')->assertForbidden();

        $this->actingAs($this->admin)->get('/joki/violations')->assertOk()->assertSee('Penjoki Nakal')->assertSee('Indikator Kinerja Penjoki');
    }

    public function test_manual_violation_is_recorded_with_actor(): void
    {
        $order = $this->order('completed');
        $this->actingAs($this->admin)->post('/joki/violations/record', [
            'user_id' => $this->joki->id, 'order_number' => $order->order_number, 'note' => 'Berkata kasar kepada pembeli',
        ])->assertSessionHas('success');

        $violation = JokiViolation::firstOrFail();
        $this->assertSame('manual', $violation->source);
        $this->assertSame($this->admin->id, $violation->created_by);
        $this->assertSame($order->id, $violation->joki_order_id);
        $this->assertSame(1, $this->violationNotices($this->owner), 'Pengelola lain diberi tahu');
        $this->assertSame(0, $this->violationNotices($this->admin), 'Pencatat tidak diberi notifikasi sendiri');
    }

    public function test_ban_returns_active_orders_and_blocks_worker_until_unbanned(): void
    {
        $working = $this->order('in_progress');
        $waiting = $this->order('awaiting_confirmation');

        $this->actingAs($this->admin)->post("/joki/violations/users/{$this->joki->id}/ban", ['reason' => 'Sering kabur dari order'])->assertSessionHas('success');

        $this->assertTrue($this->joki->fresh()->isJokiBanned());
        $this->assertSame('queued', $working->fresh()->status);
        $this->assertNull($working->fresh()->assigned_user_id);
        $this->assertSame('awaiting_confirmation', $waiting->fresh()->status, 'Bukti sudah dikirim → tetap, ditangani admin');
        $this->assertSame(0, JokiViolation::count(), 'Pengembalian karena ban tidak dihitung sebagai pelepasan penjoki');

        // Penjoki yang di-ban tidak bisa melihat/mengerjakan order & tidak bisa ditugaskan
        $joki = $this->joki->fresh();
        $this->actingAs($joki)->get('/joki/orders')->assertOk()->assertSee('dinonaktifkan')->assertDontSee($waiting->order_number);
        $this->actingAs($joki)->get("/joki/orders/{$waiting->id}")->assertForbidden();
        $this->actingAs($this->admin)->post("/joki/orders/{$working->id}/assign", ['assigned_user_id' => $joki->id])->assertSessionHas('error');

        // Customer tidak melihat alasan internal
        $this->actingAs($this->customer)->get("/pesanan-joki/{$working->id}")->assertOk()->assertSee('Order dialihkan ke penjoki lain.')->assertDontSee('dinonaktifkan admin');

        $this->actingAs($this->owner)->post("/joki/violations/users/{$joki->id}/unban", ['reason' => 'Sudah dibina'])->assertSessionHas('success');
        $this->assertFalse($joki->fresh()->isJokiBanned());
        $this->actingAs($this->admin)->post("/joki/orders/{$working->id}/assign", ['assigned_user_id' => $joki->id])->assertSessionHas('success');
    }

    public function test_managers_cannot_be_banned(): void
    {
        $this->actingAs($this->owner)->post("/joki/violations/users/{$this->admin->id}/ban", ['reason' => 'Coba ban administrator'])->assertSessionHas('error');
        $this->assertFalse($this->admin->fresh()->isJokiBanned());
    }

    public function test_ban_is_recorded_in_activity_log(): void
    {
        $this->actingAs($this->admin)->post("/joki/violations/users/{$this->joki->id}/ban", ['reason' => 'Sering kabur dari order']);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'pelanggaran', 'description' => 'penjoki di-ban',
            'causer_id' => $this->admin->id, 'subject_id' => $this->joki->id,
        ]);
    }
}
