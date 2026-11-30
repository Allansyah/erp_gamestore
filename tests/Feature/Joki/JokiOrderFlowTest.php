<?php

namespace Tests\Feature\Joki;

use App\Models\JokiOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Xendit\Invoice\InvoiceApi;

/**
 * Phase 3 — JOK-01..05: order joki, pembayaran Xendit (mock), penugasan, tracking, konfirmasi/komplain, refund.
 */
class JokiOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-test';

    private int $serviceId;
    private $xendit;
    private User $customer;
    private User $admin;
    private User $joki;

    protected function setUp(): void
    {
        parent::setUp();
        config(['xendit.webhook_verification_token' => self::TOKEN, 'xendit.secret_key' => 'xnd_development_dummy']);
        Storage::fake('local');

        // Role Joki + permission order dibuat oleh migration; Administrator diberi akses kelola seperti di migration
        Role::findOrCreate('Customer', 'web');
        Role::findOrCreate('Superuser', 'web');
        Permission::findOrCreate('read dashboard', 'web');
        Permission::findOrCreate('read finance', 'web');
        Role::findOrCreate('Administrator', 'web')->givePermissionTo(['read dashboard', 'read finance', 'read joki', 'read joki/orders', 'update joki/orders']);

        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'Mobile Legends', 'code' => 'ML', 'created_at' => now(), 'updated_at' => now()]);
        $this->serviceId = DB::table('list_jokis')->insertGetId([
            'game_id' => $gameId, 'judul' => 'Joki Epic ke Legend', 'harga' => 75000, 'estimasi_waktu' => '2 hari',
            'status' => 'ready', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->customer = User::factory()->create();
        $this->customer->assignRole('Customer');
        $this->admin = User::factory()->create(['name' => 'Admin']);
        $this->admin->assignRole('Administrator');
        $this->joki = User::factory()->create(['name' => 'Penjoki Satu']);
        $this->joki->assignRole('Joki');

        $this->xendit = Mockery::mock(InvoiceApi::class);
        $this->app->instance(InvoiceApi::class, $this->xendit);
    }

    private function order(): JokiOrder
    {
        $this->xendit->shouldReceive('createInvoice')->once()
            ->andReturn(['id' => 'inv_joki', 'invoice_url' => 'https://checkout-staging.xendit.co/inv_joki', 'status' => 'PENDING']);

        $this->actingAs($this->customer)->post("/joki/service/{$this->serviceId}/order", ['game_user_id' => '12345678 (1234)', 'notes' => 'Target Legend V'])
            ->assertRedirect('https://checkout-staging.xendit.co/inv_joki');

        return JokiOrder::latest('id')->firstOrFail();
    }

    private function webhook(JokiOrder $order, array $overrides = [])
    {
        return $this->postJson('/api/xendit-webhook', array_merge([
            'id' => 'inv_joki', 'external_id' => $order->order_number, 'status' => 'PAID',
            'amount' => 75000, 'paid_amount' => 75000, 'currency' => 'IDR', 'payment_channel' => 'BCA',
        ], $overrides), ['x-callback-token' => self::TOKEN]);
    }

    private function paidOrder(): JokiOrder
    {
        $order = $this->order();
        $this->webhook($order)->assertOk()->assertJson(['status' => 'paid']);

        return $order->fresh();
    }

    private function inProgressOrder(): JokiOrder
    {
        $order = $this->paidOrder();
        $this->actingAs($this->admin)->post("/joki/orders/{$order->id}/assign", ['assigned_user_id' => $this->joki->id]);
        $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/start");

        return $order->fresh();
    }

    private function awaitingOrder(): JokiOrder
    {
        $order = $this->inProgressOrder();
        $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/submit", [
            'note' => 'Sudah Legend V', 'attachment' => UploadedFile::fake()->image('bukti.png'),
        ])->assertSessionHasNoErrors();

        return $order->fresh();
    }

    // JOK-01
    public function test_order_stores_snapshot_and_catalog_change_does_not_alter_it(): void
    {
        DB::table('list_jokis')->where('id', $this->serviceId)->update([
            'package_requirement' => 'Epic V',
            'package_target' => 'Legend V',
        ]);
        $this->actingAs($this->customer)->get(route('joki.detail', $this->serviceId))
            ->assertOk()->assertSee('Syarat awal')->assertSee('Target atau hasil paket')->assertSee('Legend V');

        $order = $this->order();

        $this->assertSame('waiting_payment', $order->status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame(75000, $order->amount);
        $this->assertSame('Joki Epic ke Legend', $order->service_snapshot['judul']);
        $this->assertStringStartsWith('JOKI-', $order->order_number);

        DB::table('list_jokis')->where('id', $this->serviceId)->update(['harga' => 999999, 'judul' => 'Berubah', 'package_target' => 'Mythic']);
        $this->assertSame(75000, $order->fresh()->amount);
        $this->assertSame('Joki Epic ke Legend', $order->fresh()->service_snapshot['judul']);
        $this->assertSame('Epic V', $order->fresh()->service_snapshot['package_requirement']);
        $this->assertSame('Legend V', $order->fresh()->service_snapshot['package_target']);
    }

    public function test_admin_sets_estimate_and_queue_flags_late_orders(): void
    {
        $this->freezeTime();
        $order = $this->paidOrder();
        $url = route('admin.joki-orders.estimate', $order);
        $start = now()->addHour()->format('Y-m-d\TH:i');
        $finish = now()->addHours(3)->format('Y-m-d\TH:i');
        $data = [
            'estimated_start_at' => $start,
            'estimated_finish_at' => $finish,
            'estimate_reason' => 'Penjoki tersedia setelah order sebelumnya.',
        ];

        $this->actingAs($this->joki)->patch($url, $data)->assertForbidden();
        $this->actingAs($this->admin)->patch($url, array_replace($data, ['estimated_finish_at' => $start]))
            ->assertSessionHas('error');
        $this->assertNull($order->fresh()->estimated_finish_at);

        $this->patch($url, $data)->assertSessionHas('success');
        $order->refresh();
        $this->assertSame($start, $order->estimated_start_at->format('Y-m-d\TH:i'));
        $this->assertSame($finish, $order->estimated_finish_at->format('Y-m-d\TH:i'));
        $this->assertDatabaseHas('joki_order_events', ['joki_order_id' => $order->id, 'type' => 'estimate']);
        $this->patch($url, $data)->assertSessionHas('error');
        $this->assertSame(1, $order->events()->where('type', 'estimate')->count());
        $this->assertSame(1, $this->customer->notifications()
            ->where('data->title', 'Estimasi pesanan diperbarui')->count());

        $this->actingAs($this->customer)->get(route('joki-orders.show', $order))
            ->assertOk()->assertSee('Perkiraan mulai')->assertSee('Perkiraan selesai')->assertSee($data['estimate_reason']);

        $queue = route('admin.joki-orders.index', ['status' => 'overdue']);
        $this->actingAs($this->admin)->get($queue)->assertOk()->assertDontSee($order->order_number);
        $this->travel(2)->hours();
        $this->get($queue)->assertOk()->assertSee($order->order_number);
    }

    public function test_estimate_notifies_worker_and_stays_visible_after_order_closes(): void
    {
        $this->freezeTime();
        $order = $this->paidOrder();
        $this->actingAs($this->admin)->post("/joki/orders/{$order->id}/assign", ['assigned_user_id' => $this->joki->id]);

        $this->patch(route('admin.joki-orders.estimate', $order), [
            'estimated_start_at' => now()->addHour()->format('Y-m-d\TH:i'),
            'estimated_finish_at' => now()->addHours(2)->format('Y-m-d\TH:i'),
            'estimate_reason' => 'Menunggu antrean penjoki.',
        ])->assertSessionHas('success');

        $this->assertSame(1, $this->joki->notifications()
            ->where('data->title', 'Estimasi pesanan diperbarui')->count());

        $finish = now()->addHours(2)->format('d/m/Y H:i');
        $order->refresh()->update(['status' => 'completed', 'completed_at' => now()]);
        $this->assertFalse($order->fresh()->canUpdateEstimate());

        $this->actingAs($this->customer)->get(route('joki-orders.show', $order))
            ->assertOk()->assertSee('Perkiraan selesai')->assertSee($finish);
    }

    public function test_two_buyers_of_same_service_have_independent_orders(): void
    {
        $first = $this->paidOrder();
        $other = User::factory()->create();
        $this->xendit->shouldReceive('createInvoice')->once()->andReturn(['id' => 'inv_2', 'invoice_url' => 'https://x/inv_2']);
        $this->actingAs($other)->post("/joki/service/{$this->serviceId}/order", ['game_user_id' => 'abc']);

        $second = JokiOrder::where('user_id', $other->id)->firstOrFail();
        $this->assertSame('queued', $first->fresh()->status);
        $this->assertSame('waiting_payment', $second->status);
    }

    public function test_pending_order_reuses_invoice_instead_of_creating_duplicate(): void
    {
        $this->order();

        $this->actingAs($this->customer)->post("/joki/service/{$this->serviceId}/order", ['game_user_id' => 'x'])
            ->assertRedirect('https://checkout-staging.xendit.co/inv_joki');
        $this->assertSame(1, JokiOrder::count());
    }

    public function test_guest_and_unverified_user_cannot_order(): void
    {
        $this->post("/joki/service/{$this->serviceId}/order", ['game_user_id' => 'x'])->assertRedirect(route('login'));

        $unverified = User::factory()->unverified()->create();
        $this->actingAs($unverified)->post("/joki/service/{$this->serviceId}/order", ['game_user_id' => 'x'])
            ->assertRedirect(route('verification.notice'));
        $this->assertSame(0, JokiOrder::count());
    }

    public function test_detail_page_shows_order_form_instead_of_fake_whatsapp(): void
    {
        $this->get("/joki/service/{$this->serviceId}")->assertOk()->assertSee('Login untuk Memesan')->assertDontSee('Pesan Via WhatsApp');
        $this->actingAs($this->customer)->get("/joki/service/{$this->serviceId}")->assertOk()->assertSee('Pesan &amp; Bayar', false);
    }

    // JOK-02
    public function test_webhook_marks_paid_once_and_queues_order(): void
    {
        $order = $this->paidOrder();

        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('queued', $order->status);
        $this->assertSame('BCA', $order->payment_method);
        $this->webhook($order)->assertJson(['status' => 'already_paid']);
        $this->assertSame(1, $order->events()->where('type', 'payment')->count());
    }

    public function test_webhook_rejects_wrong_amount_invoice_or_token(): void
    {
        $order = $this->order();

        $this->webhook($order, ['amount' => 1000, 'paid_amount' => 1000])->assertStatus(422);
        $this->webhook($order, ['id' => 'inv_lain'])->assertStatus(422);
        $this->postJson('/api/xendit-webhook', ['external_id' => $order->order_number, 'status' => 'PAID'], ['x-callback-token' => 'salah'])->assertStatus(401);

        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_redirect_is_not_payment_proof(): void
    {
        $order = $this->order();
        $invoice = Mockery::mock();
        $invoice->shouldReceive('getStatus')->andReturn('PENDING');
        $this->xendit->shouldReceive('getInvoiceById')->andReturn($invoice);

        $this->actingAs($this->customer)->get("/pesanan-joki/{$order->id}/pembayaran")->assertRedirect(route('joki-orders.show', $order));
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_expired_payment_closes_order_and_late_payment_is_still_processed(): void
    {
        $order = $this->order();
        $order->update(['expired_at' => now()->subMinute()]);

        $this->artisan('joki:expire-payments')->assertSuccessful();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('expired', $order->fresh()->payment_status);

        $this->webhook($order)->assertJson(['status' => 'paid']);
        $this->assertSame('queued', $order->fresh()->status);
    }

    public function test_customer_can_cancel_only_unpaid_order(): void
    {
        $order = $this->order();
        $this->xendit->shouldReceive('expireInvoice')->once()->with('inv_joki');
        $this->actingAs($this->customer)->post("/pesanan-joki/{$order->id}/batal");
        $this->assertSame('cancelled', $order->fresh()->payment_status);

        $paid = JokiOrder::create($order->only(['user_id', 'list_joki_id', 'service_snapshot', 'game_user_id', 'amount']) + [
            'order_number' => 'JOKI-PAID', 'payment_status' => 'paid', 'status' => 'queued',
        ]);
        $this->actingAs($this->customer)->post("/pesanan-joki/{$paid->id}/batal")->assertSessionHas('error');
        $this->assertSame('queued', $paid->fresh()->status);
    }

    // JOK-03
    public function test_admin_assigns_and_reassignment_is_logged(): void
    {
        $order = $this->paidOrder();
        $joki2 = User::factory()->create(['name' => 'Penjoki Dua']);
        $joki2->assignRole('Joki');

        $this->actingAs($this->admin)->get('/joki/orders?status=unassigned')->assertOk()->assertSee($order->order_number);
        $this->actingAs($this->admin)->post("/joki/orders/{$order->id}/assign", ['assigned_user_id' => $this->joki->id])->assertSessionHas('success');
        $this->assertSame('assigned', $order->fresh()->status);

        $this->actingAs($this->admin)->post("/joki/orders/{$order->id}/assign", ['assigned_user_id' => $joki2->id]);
        $this->assertSame($joki2->id, $order->fresh()->assigned_user_id);
        $this->assertSame(2, $order->events()->where('type', 'assign')->count());
        $this->assertStringContainsString('sebelumnya Penjoki Satu', $order->events()->where('type', 'assign')->reorder('id', 'desc')->value('note'));

        // Customer tidak bisa ditugaskan
        $this->actingAs($this->admin)->post("/joki/orders/{$order->id}/assign", ['assigned_user_id' => $this->customer->id])->assertSessionHas('error');
    }

    public function test_joki_only_sees_and_works_on_assigned_orders(): void
    {
        $order = $this->paidOrder();
        $other = User::factory()->create();
        $other->assignRole('Joki');
        $this->actingAs($this->admin)->post("/joki/orders/{$order->id}/assign", ['assigned_user_id' => $this->joki->id]);

        $this->actingAs($this->joki)->get('/joki/orders')->assertOk()->assertSee($order->order_number);
        $this->actingAs($other)->get('/joki/orders')->assertOk()->assertDontSee($order->order_number);
        $this->actingAs($other)->get("/joki/orders/{$order->id}")->assertForbidden();
        $this->actingAs($other)->post("/joki/orders/{$order->id}/start")->assertForbidden();

        // Penjoki tidak bisa mengelola (tugaskan / batalkan)
        $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/assign", ['assigned_user_id' => $this->joki->id])->assertForbidden();
        $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/cancel", ['reason' => 'x'])->assertForbidden();
    }

    public function test_customer_cannot_access_admin_order_pages(): void
    {
        $order = $this->paidOrder();

        $this->actingAs($this->customer)->get('/joki/orders')->assertForbidden();
        $this->actingAs($this->customer)->get("/joki/orders/{$order->id}")->assertForbidden();
    }

    public function test_joki_lands_on_order_queue_and_cannot_open_dashboard_or_finance(): void
    {
        $this->post('/login', ['email' => $this->joki->email, 'password' => 'password'])
            ->assertRedirect(route('admin.joki-orders.index', absolute: false));

        $this->actingAs($this->joki)->get('/dashboard')->assertForbidden();
        $this->actingAs($this->joki)->get('/finance')->assertForbidden();
        $this->actingAs($this->joki)->get('/jual/my-account')->assertForbidden();
    }

    // JOK-04
    public function test_work_flow_with_timeline_and_invalid_transitions_rejected(): void
    {
        $order = $this->inProgressOrder();
        $this->assertSame('in_progress', $order->status);

        $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/progress", ['note' => 'Sudah Mythic'])->assertSessionHas('success');

        // Customer belum boleh konfirmasi; bukti wajib saat submit
        $this->actingAs($this->customer)->post("/pesanan-joki/{$order->id}/konfirmasi")->assertSessionHas('error');
        $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/submit", ['note' => 'Selesai'])->assertSessionHasErrors('attachment');
        // Mulai lagi dari in_progress tidak sah
        $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/start")->assertSessionHas('error');

        $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/submit", [
            'note' => 'Sudah Legend V', 'attachment' => UploadedFile::fake()->image('bukti.png'),
        ]);
        $order->refresh();
        $this->assertSame('awaiting_confirmation', $order->status);
        $this->assertNotNull($order->awaiting_confirmation_at);

        $this->actingAs($this->customer)->get("/pesanan-joki/{$order->id}")->assertOk()
            ->assertSee('Sudah Mythic')->assertSee('Sudah Legend V')->assertSee('Lihat bukti');
    }

    public function test_proof_is_private(): void
    {
        $order = $this->awaitingOrder();
        $event = $order->events()->whereNotNull('attachment_path')->firstOrFail();
        $url = "/pesanan-joki/{$order->id}/bukti/{$event->id}";

        $this->actingAs($this->customer)->get($url)->assertOk();
        $this->actingAs($this->joki)->get($url)->assertOk();
        $this->actingAs($this->admin)->get($url)->assertOk();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->assertFalse(Storage::disk('public')->exists($event->attachment_path));
    }

    public function test_other_customer_cannot_view_or_act_on_order(): void
    {
        $order = $this->awaitingOrder();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get("/pesanan-joki/{$order->id}")->assertForbidden();
        $this->actingAs($stranger)->post("/pesanan-joki/{$order->id}/konfirmasi")->assertForbidden();
        $this->assertSame('awaiting_confirmation', $order->fresh()->status);
    }

    // JOK-05
    public function test_customer_confirms_completion(): void
    {
        $order = $this->awaitingOrder();

        $this->actingAs($this->customer)->post("/pesanan-joki/{$order->id}/konfirmasi")->assertSessionHas('success');
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->completed_at);
    }

    public function test_complaint_then_admin_rework_or_close(): void
    {
        $order = $this->awaitingOrder();

        $this->actingAs($this->customer)->post("/pesanan-joki/{$order->id}/komplain", ['reason' => 'Rank belum sesuai target'])->assertSessionHas('success');
        $this->assertSame('disputed', $order->fresh()->status);
        $this->assertSame('Rank belum sesuai target', $order->fresh()->dispute_reason);

        // Komplain tidak otomatis refund
        $this->assertSame('paid', $order->fresh()->payment_status);

        $this->actingAs($this->admin)->post("/joki/orders/{$order->id}/rework", ['note' => 'Naikkan 1 bintang lagi']);
        $this->assertSame('in_progress', $order->fresh()->status);

        $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/submit", ['note' => 'Fix', 'attachment' => UploadedFile::fake()->image('b.png')]);
        $this->actingAs($this->customer)->post("/pesanan-joki/{$order->id}/komplain", ['reason' => 'Masih belum sesuai menurut saya']);
        $this->actingAs($this->admin)->post("/joki/orders/{$order->id}/complete", ['note' => 'Sudah dicek, sesuai target']);
        $this->assertSame('completed', $order->fresh()->status);
    }

    public function test_only_admin_cancels_paid_order_then_manual_refund(): void
    {
        $order = $this->inProgressOrder();

        $this->actingAs($this->admin)->post("/joki/orders/{$order->id}/cancel", ['reason' => 'Akun terkena banned'])->assertSessionHas('success');
        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('refund_pending', $order->payment_status);

        // Keputusan owner: refund 100% diproses lewat menu Refund (pengajuan otomatis 'approved')
        $refund = \App\Models\RefundRequest::firstOrFail();
        $this->assertSame('approved', $refund->status);
        $this->assertSame('admin', $refund->initiated_by);
        $this->assertSame(75000, $refund->amount);
        $this->assertSame(1, $this->customer->notifications()->where('data', 'like', '%refund_approved%')->count()); // pembeli diberi tahu

        Permission::findOrCreate('update finance/refunds', 'web');
        $this->admin->givePermissionTo('update finance/refunds');
        $proof = UploadedFile::fake()->image('trf.png');

        // Rekening belum ada → belum bisa diselesaikan
        $this->actingAs($this->admin)->post("/finance/refunds/{$refund->id}/complete", ['transfer_reference' => 'TRF-1', 'proof' => $proof])->assertSessionHas('error');
        $this->actingAs($this->customer)->post("/refund/{$refund->id}/rekening", ['bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => 'Budi'])->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.refunds.claim', $refund))->assertSessionHas('success');
        $this->actingAs($this->admin)->post("/finance/refunds/{$refund->id}/complete", ['transfer_reference' => 'TRF-1', 'proof' => $proof])->assertSessionHas('success');

        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame('TRF-1', $order->fresh()->refund_reference);
        $this->assertSame(75000, $order->fresh()->refund_amount);

        // Order final tidak bisa diubah lagi
        $this->actingAs($this->admin)->post("/joki/orders/{$order->id}/cancel", ['reason' => 'lagi'])->assertSessionHas('error');
    }

    public function test_auto_complete_after_three_days_only(): void
    {
        $order = $this->awaitingOrder();

        $order->update(['awaiting_confirmation_at' => now()->subDays(2)]);
        $this->artisan('joki:auto-complete')->assertSuccessful();
        $this->assertSame('awaiting_confirmation', $order->fresh()->status);

        $order->update(['awaiting_confirmation_at' => now()->subDays(3)->subMinute()]);
        $this->artisan('joki:auto-complete')->assertSuccessful();
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertNull($order->events()->reorder('id', 'desc')->value('user_id'), 'Dicatat sebagai sistem');
    }

    public function test_customer_order_list_shows_only_own_orders(): void
    {
        $order = $this->order();

        $this->actingAs($this->customer)->get('/pesanan-joki')->assertOk()->assertSee($order->order_number);
        $this->actingAs(User::factory()->create())->get('/pesanan-joki')->assertOk()->assertDontSee($order->order_number);
    }

    // Penjoki melepas order: tercatat, kembali ke antrean, dihitung di rekap
    public function test_joki_release_is_logged_returned_to_queue_and_counted(): void
    {
        $order = $this->inProgressOrder();

        $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/release", ['reason' => 'pendek'])->assertSessionHasErrors('reason');
        $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/release", ['reason' => 'Akun customer butuh OTP, tidak bisa lanjut'])
            ->assertRedirect(route('admin.joki-orders.index'));

        $order->refresh();
        $this->assertSame('queued', $order->status);
        $this->assertNull($order->assigned_user_id);
        $event = $order->events()->where('type', 'release')->firstOrFail();
        $this->assertSame($this->joki->id, $event->user_id);
        $this->assertStringContainsString('Penjoki Satu', $event->note);

        // Penjoki tidak lagi bisa membuka order itu; admin melihat rekap
        $this->actingAs($this->joki)->get("/joki/orders/{$order->id}")->assertForbidden();
        $this->actingAs($this->admin)->get('/joki/orders')->assertOk()->assertSee('Kinerja Penjoki')->assertSee('Penjoki Satu');

        // Alasan internal tidak tampil ke customer
        $this->actingAs($this->customer)->get("/pesanan-joki/{$order->id}")->assertOk()
            ->assertSee('Order dialihkan ke penjoki lain.')->assertDontSee('butuh OTP');
    }

    public function test_only_assigned_joki_can_release_and_admin_uses_reassign(): void
    {
        $order = $this->inProgressOrder();

        $this->actingAs($this->admin)->post("/joki/orders/{$order->id}/release", ['reason' => 'Admin mencoba melepas'])->assertSessionHas('error');
        $this->assertSame($this->joki->id, $order->fresh()->assigned_user_id);

        $order->update(['status' => 'awaiting_confirmation']);
        $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/release", ['reason' => 'Sudah kirim bukti tapi mau lepas'])->assertSessionHas('error');
    }

    public function test_frequent_releases_are_flagged_in_worker_stats(): void
    {
        for ($i = 0; $i < JokiOrder::RELEASE_WARNING_COUNT; $i++) {
            $order = JokiOrder::create([
                'order_number' => "JOKI-R{$i}", 'user_id' => $this->customer->id, 'list_joki_id' => $this->serviceId,
                'service_snapshot' => ['judul' => 'x'], 'game_user_id' => 'x', 'amount' => 75000,
                'payment_status' => 'paid', 'status' => 'assigned', 'assigned_user_id' => $this->joki->id,
            ]);
            $this->actingAs($this->joki)->post("/joki/orders/{$order->id}/release", ['reason' => 'Tidak sempat mengerjakan']);
        }

        $this->actingAs($this->admin)->get('/joki/orders')->assertOk()->assertSee('table-danger', false);
    }

    // Pembayaran joki tampil di riwayat customer, Finance dan Dashboard
    public function test_joki_payments_appear_in_history_finance_and_dashboard(): void
    {
        $order = $this->paidOrder();

        $this->actingAs($this->customer)->get('/payment/history')->assertOk()->assertSee('Pembayaran Joki')->assertSee($order->order_number);
        $this->actingAs($this->admin)->get('/finance')->assertOk()->assertSee('Jasa Joki')->assertSee($order->order_number)->assertSee('75.000');
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertSee('Revenue Joki Bulan Ini')->assertSee('Rp 75.000');
    }

    public function test_progress_percent_is_visible_to_customer_and_reaches_100_on_submit(): void
    {
        $order = $this->inProgressOrder();

        $this->actingAs($this->joki)->post(route('admin.joki-orders.progress', $order), [
            'note' => 'Rank naik ke Epic III',
            'progress_percent' => 60,
        ])->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(60, $order->progress_percent);
        $this->assertStringContainsString('Progres 60%', $order->events()->where('type', 'progress')->latest('id')->first()->note);

        $this->actingAs($this->customer)->get(route('joki-orders.show', $order))
            ->assertOk()->assertSee('Progres pengerjaan')->assertSee('60%');

        $this->actingAs($this->joki)->post(route('admin.joki-orders.submit', $order), [
            'note' => 'Pengerjaan selesai.',
            'attachment' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHas('success');

        $this->assertSame(100, $order->fresh()->progress_percent);
    }

    public function test_worker_stats_report_estimate_accuracy_and_average_hours(): void
    {
        $this->freezeTime();

        $onTime = $this->paidOrder();
        $onTime->assigned_user_id = $this->joki->id;
        $onTime->paid_at = now()->subHours(3);
        $onTime->estimated_finish_at = now()->addHours(2);
        $onTime->status = 'completed';
        $onTime->completed_at = now();
        $onTime->save();

        $late = $onTime->replicate();
        $late->order_number = $onTime->order_number.'-LATE';
        $late->xendit_invoice_id = null;
        $late->xendit_payment_request_id = null;
        $late->paid_at = now()->subHours(5);
        $late->estimated_finish_at = now()->subHour();
        $late->completed_at = now();
        $late->save();

        $stat = \App\Services\JokiViolationMonitor::stats(collect([$this->joki]), 30)->first();

        $this->assertSame(2, $stat->completed);
        $this->assertSame(1, $stat->on_time);
        $this->assertSame(1, $stat->late);
        $this->assertSame(4.0, $stat->avg_hours);
    }
}
