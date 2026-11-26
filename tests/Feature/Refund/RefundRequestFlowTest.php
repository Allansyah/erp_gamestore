<?php

namespace Tests\Feature\Refund;

use App\Models\JokiOrder;
use App\Models\RefundRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Keputusan owner 2026-11-27: refund 100%, alur sama untuk joki & pembelian akun.
 * Customer ajukan (alasan + rekening) → admin setujui/tolak → admin transfer + bukti → selesai.
 */
class RefundRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $admin;
    private User $owner;
    private JokiOrder $order;
    private Transaction $tx;

    private const BANK = ['bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => 'Budi Santoso'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        Role::findOrCreate('Customer', 'web');
        Role::findOrCreate('Superuser', 'web');
        foreach (['read finance/refunds', 'update finance/refunds', 'read joki/orders', 'update joki/orders'] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        Role::findOrCreate('Administrator', 'web')->givePermissionTo(['read finance/refunds', 'update finance/refunds', 'read joki/orders', 'update joki/orders']);

        $this->customer = User::factory()->create(['name' => 'Budi']);
        $this->customer->assignRole('Customer');
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Administrator');
        $this->owner = User::factory()->create();
        $this->owner->assignRole('Superuser');

        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'ML', 'code' => 'ML', 'created_at' => now(), 'updated_at' => now()]);
        $serviceId = DB::table('list_jokis')->insertGetId([
            'game_id' => $gameId, 'judul' => 'Joki Rank', 'harga' => 75000, 'status' => 'ready', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->order = JokiOrder::create([
            'order_number' => 'JOKI-TEST-1', 'user_id' => $this->customer->id, 'list_joki_id' => $serviceId,
            'service_snapshot' => ['judul' => 'Joki Rank'], 'game_user_id' => '123', 'amount' => 75000, 'paid_amount' => 75000,
            'payment_status' => 'paid', 'paid_at' => now(), 'status' => 'queued',
        ]);

        $akunId = DB::table('akun_game')->insertGetId(['game_id' => $gameId, 'judul' => 'Akun Sultan', 'status' => 'sold', 'created_at' => now(), 'updated_at' => now()]);
        $this->tx = Transaction::create([
            'akun_game_id' => $akunId, 'user_id' => $this->customer->id, 'transaction_id' => 'INV-TEST-1',
            'amount' => 50000, 'paid_amount' => 50000, 'status' => 'paid', 'paid_at' => now(),
        ]);
    }

    private function requestJoki(): RefundRequest
    {
        $this->actingAs($this->customer)->post("/refund/ajukan/joki/{$this->order->id}", ['reason' => 'Berubah pikiran, belum dikerjakan', 'agree' => '1'] + self::BANK)
            ->assertRedirect(route('refunds.index'));

        return RefundRequest::latest('id')->firstOrFail();
    }

    public function test_customer_requests_joki_refund_and_managers_are_notified(): void
    {
        $this->actingAs($this->customer)->get("/refund/ajukan/joki/{$this->order->id}")->assertOk()->assertSee('Rp 75.000');

        $refund = $this->requestJoki();
        $this->assertSame('requested', $refund->status);
        $this->assertSame(75000, $refund->amount, 'Refund 100%');
        $this->assertSame('customer', $refund->initiated_by);
        $this->assertSame('queued', $this->order->fresh()->status, 'Belum dibatalkan sebelum disetujui');

        // Nomor rekening terenkripsi di database
        $this->assertNotSame('1234567890', DB::table('refund_requests')->value('account_number'));
        $this->assertSame('1234567890', $refund->account_number);

        // Notifikasi ke Superuser & Administrator
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertSame(1, $this->owner->notifications()->count());
        $this->assertTrue($this->order->events()->where('type', 'refund')->exists());

        // Tidak bisa mengajukan dua kali
        $this->actingAs($this->customer)->post("/refund/ajukan/joki/{$this->order->id}", ['reason' => 'Ajukan lagi dong', 'agree' => '1'] + self::BANK)
            ->assertSessionHas('error');
        $this->assertSame(1, RefundRequest::count());
    }

    public function test_other_user_cannot_request_refund_for_someone_elses_order(): void
    {
        $other = User::factory()->create();
        $this->actingAs($other)->get("/refund/ajukan/joki/{$this->order->id}")->assertForbidden();
        $this->actingAs($other)->post("/refund/ajukan/akun/{$this->tx->id}", ['reason' => 'Bukan punya saya', 'agree' => '1'] + self::BANK)->assertForbidden();
        $this->assertSame(0, RefundRequest::count());
    }

    public function test_validation_requires_bank_details_and_agreement(): void
    {
        $this->actingAs($this->customer)->post("/refund/ajukan/joki/{$this->order->id}", ['reason' => 'Alasan yang cukup panjang', 'account_number' => '12ab'])
            ->assertSessionHasErrors(['bank_name', 'account_number', 'account_holder', 'agree']);
    }

    public function test_approve_then_complete_with_proof_refunds_full_amount(): void
    {
        $refund = $this->requestJoki();

        $this->actingAs($this->admin)->post("/finance/refunds/{$refund->id}/approve", ['note' => 'Disetujui'])->assertSessionHas('success');
        $this->assertSame('approved', $refund->fresh()->status);
        $this->assertSame('cancelled', $this->order->fresh()->status);
        $this->assertSame('refund_pending', $this->order->fresh()->payment_status);
        $this->assertSame(1, $this->customer->notifications()->count());

        // Bukti transfer wajib
        $this->actingAs($this->admin)->post("/finance/refunds/{$refund->id}/complete", ['transfer_reference' => 'TRF-9'])->assertSessionHasErrors('proof');
        $this->actingAs($this->admin)->post("/finance/refunds/{$refund->id}/complete", [
            'transfer_reference' => 'TRF-9', 'proof' => UploadedFile::fake()->image('bukti.png'),
        ])->assertSessionHas('success');

        $refund->refresh();
        $this->assertSame('completed', $refund->status);
        $this->assertSame($this->admin->id, $refund->completed_by);
        $this->assertSame('refunded', $this->order->fresh()->payment_status);
        $this->assertSame(75000, $this->order->fresh()->refund_amount);
        $this->assertSame(2, $this->customer->notifications()->count());

        // Bukti transfer privat: pemilik & pengelola refund saja
        $this->actingAs($this->customer)->get("/refund/{$refund->id}/bukti")->assertOk();
        $this->actingAs($this->admin)->get("/refund/{$refund->id}/bukti")->assertOk();
        $this->actingAs(User::factory()->create())->get("/refund/{$refund->id}/bukti")->assertForbidden();

        // Tidak bisa diselesaikan dua kali
        $this->actingAs($this->admin)->post("/finance/refunds/{$refund->id}/complete", [
            'transfer_reference' => 'TRF-10', 'proof' => UploadedFile::fake()->image('b.png'),
        ])->assertSessionHas('error');
        $this->assertSame('TRF-9', $refund->fresh()->transfer_reference);
    }

    public function test_reject_keeps_order_running_and_customer_can_request_again(): void
    {
        $refund = $this->requestJoki();

        $this->actingAs($this->admin)->post("/finance/refunds/{$refund->id}/reject", ['reason' => 'pendek'])->assertSessionHasErrors('reason');
        $this->actingAs($this->admin)->post("/finance/refunds/{$refund->id}/reject", ['reason' => 'Order sudah 90% dikerjakan, mohon tunggu'])->assertSessionHas('success');

        $this->assertSame('rejected', $refund->fresh()->status);
        $this->assertSame('queued', $this->order->fresh()->status);
        $this->assertSame('paid', $this->order->fresh()->payment_status);
        $this->actingAs($this->customer)->get('/refund')->assertOk()->assertSee('Order sudah 90% dikerjakan');

        // Ditolak → boleh mengajukan lagi
        $this->requestJoki();
        $this->assertSame(2, RefundRequest::count());
    }

    public function test_account_purchase_refund_follows_same_flow(): void
    {
        $this->actingAs($this->customer)->post("/refund/ajukan/akun/{$this->tx->id}", ['reason' => 'Akun tidak bisa login sama sekali', 'agree' => '1'] + self::BANK)
            ->assertRedirect(route('refunds.index'));
        $refund = RefundRequest::firstOrFail();
        $this->assertSame(50000, $refund->amount);

        $this->actingAs($this->admin)->post("/finance/refunds/{$refund->id}/approve")->assertSessionHas('success');
        $this->assertSame('refund_pending', $this->tx->fresh()->status);
        $this->assertSame('paid', $this->tx->fresh()->status_before_refund);

        $this->actingAs($this->admin)->post("/finance/refunds/{$refund->id}/complete", [
            'transfer_reference' => 'TRF-AKUN', 'proof' => UploadedFile::fake()->image('b.png'),
        ])->assertSessionHas('success');
        $this->assertSame('refunded', $this->tx->fresh()->status);
        $this->assertSame('TRF-AKUN', $this->tx->fresh()->refund_reference);
    }

    public function test_ineligible_orders_cannot_be_refunded(): void
    {
        $this->order->update(['status' => 'completed']);
        $this->actingAs($this->customer)->get("/refund/ajukan/joki/{$this->order->id}")->assertOk()->assertSee('sudah selesai');
        $this->actingAs($this->customer)->post("/refund/ajukan/joki/{$this->order->id}", ['reason' => 'Mau refund padahal selesai', 'agree' => '1'] + self::BANK)
            ->assertSessionHas('error');

        $this->tx->update(['status' => 'pending']);
        $this->actingAs($this->customer)->post("/refund/ajukan/akun/{$this->tx->id}", ['reason' => 'Belum bayar tapi refund', 'agree' => '1'] + self::BANK)
            ->assertSessionHas('error');

        $this->assertSame(0, RefundRequest::count());
    }

    // Keputusan owner: komplain/refund pembelian akun maksimal 3 hari sejak dibayar
    public function test_account_refund_window_is_three_days_except_exception_status(): void
    {
        $data = ['reason' => 'Akun tidak bisa login sama sekali', 'agree' => '1'] + self::BANK;

        $this->tx->update(['paid_at' => now()->subDays(3)->subHour()]);
        $this->actingAs($this->customer)->get("/refund/ajukan/akun/{$this->tx->id}")->assertOk()->assertSee('3 hari');
        $this->actingAs($this->customer)->post("/refund/ajukan/akun/{$this->tx->id}", $data)->assertSessionHas('error');
        $this->assertSame(0, RefundRequest::count());

        // Kesalahan toko (akun tidak tersedia setelah bayar) tetap boleh walau lewat 3 hari
        $this->tx->update(['status' => 'exception']);
        $this->actingAs($this->customer)->post("/refund/ajukan/akun/{$this->tx->id}", $data)->assertRedirect(route('refunds.index'));

        // Masih dalam 3 hari → boleh
        $this->tx->update(['status' => 'paid', 'paid_at' => now()->subDays(2)]);
        RefundRequest::query()->update(['status' => 'rejected']);
        $this->actingAs($this->customer)->post("/refund/ajukan/akun/{$this->tx->id}", $data)->assertRedirect(route('refunds.index'));
        $this->assertSame(2, RefundRequest::count());
    }

    public function test_only_refund_managers_can_access_admin_pages(): void
    {
        $refund = $this->requestJoki();
        $joki = User::factory()->create();
        $joki->assignRole('Joki');

        $this->actingAs($this->admin)->get('/finance/refunds')->assertOk()->assertSee('JOKI-TEST-1');
        $this->actingAs($this->admin)->get("/finance/refunds/{$refund->id}")->assertOk()->assertSee('1234567890');
        $this->actingAs($this->owner)->get('/finance/refunds?status=requested&kind=joki&q=Budi')->assertOk()->assertSee('JOKI-TEST-1');

        $this->actingAs($joki)->get('/finance/refunds')->assertForbidden();
        $this->actingAs($joki)->post("/finance/refunds/{$refund->id}/approve")->assertForbidden();
        $this->actingAs($this->customer)->get('/finance/refunds')->assertForbidden();
        $this->assertSame('requested', $refund->fresh()->status);
    }

    public function test_admin_cancel_creates_approved_refund_and_customer_completes_bank(): void
    {
        $this->actingAs($this->admin)->post("/joki/orders/{$this->order->id}/cancel", ['reason' => 'Server game maintenance lama'])->assertSessionHas('success');

        $refund = RefundRequest::firstOrFail();
        $this->assertSame('approved', $refund->status);
        $this->assertFalse($refund->hasBankDetails());
        $this->actingAs($this->customer)->get('/refund')->assertOk()->assertSee('Lengkapi data rekening');
        $this->actingAs($this->customer)->get("/pesanan-joki/{$this->order->id}")->assertOk()->assertSee('Lengkapi data rekening');

        $this->actingAs($this->customer)->post("/refund/{$refund->id}/rekening", self::BANK)->assertSessionHas('success');
        $this->assertTrue($refund->fresh()->hasBankDetails());
        $this->assertSame(1, $this->admin->notifications()->where('data', 'like', '%refund_bank%')->count());

        // Customer lain tidak bisa mengubah rekening
        $this->actingAs(User::factory()->create())->post("/refund/{$refund->id}/rekening", self::BANK)->assertForbidden();
    }
}
