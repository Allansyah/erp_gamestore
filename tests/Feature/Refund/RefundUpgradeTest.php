<?php

namespace Tests\Feature\Refund;

use App\Models\AkunGame;
use App\Models\JokiOrder;
use App\Models\RefundRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Services\RefundService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RefundUpgradeTest extends TestCase
{
    use RefreshDatabase;

    private const BANK = ['bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => 'Pembeli'];
    private const REASON = 'Akun tidak bisa login sama sekali';
    private User $buyer;
    private User $admin;
    private AkunGame $account;
    private Transaction $transaction;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();

        $permissions = ['read finance/refunds', 'update finance/refunds', 'create jual/my-account'];
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        Role::findOrCreate('Administrator', 'web')->givePermissionTo($permissions);
        $this->admin = User::factory()->create()->assignRole('Administrator');
        $this->buyer = User::factory()->create()->assignRole(Role::findOrCreate('Customer', 'web'));

        $game = DB::table('kategori_game')->insertGetId(['name' => 'Game Test', 'code' => 'RF']);
        $this->account = AkunGame::create(['game_id' => $game, 'judul' => 'Akun Test', 'status' => 'sold']);
        $this->transaction = Transaction::create([
            'akun_game_id' => $this->account->id, 'user_id' => $this->buyer->id,
            'transaction_id' => 'INV-REFUND-UPGRADE', 'status' => 'paid',
            'paid_at' => now(), 'amount' => 75000, 'paid_amount' => 77001,
        ]);
    }

    private function accountPayload(): array
    {
        return [
            'reason' => self::REASON,
            'reason_code' => 'login_failed',
            'evidence' => [UploadedFile::fake()->image('login.png')],
            'agree' => '1',
        ] + self::BANK;
    }

    private function accountRequestUrl(): string
    {
        return route('refunds.store', ['akun', $this->transaction->id]);
    }

    private function jokiOrder(string $status): JokiOrder
    {
        $service = DB::table('list_jokis')->insertGetId([
            'game_id' => $this->account->game_id, 'judul' => 'Joki Test', 'harga' => 75000, 'status' => 'ready', 'is_active' => true,
        ]);

        return JokiOrder::create([
            'order_number' => JokiOrder::generateOrderNumber(), 'user_id' => $this->buyer->id, 'list_joki_id' => $service,
            'service_snapshot' => ['judul' => 'Joki Test'], 'game_user_id' => '123',
            'amount' => 75000, 'paid_amount' => 77001, 'payment_status' => 'paid',
            'status' => $status, 'paid_at' => now(),
        ]);
    }

    private function approvedAccountRefund(): RefundRequest
    {
        $refund = RefundService::adminInitiated($this->transaction, $this->admin, self::REASON);
        return RefundService::updateBank($refund, self::BANK, $this->buyer);
    }

    private function complete(RefundRequest $refund, User $admin)
    {
        return $this->actingAs($admin)->post(route('admin.refunds.complete', $refund), [
            'transfer_reference' => 'TRF-UPGRADE', 'proof' => UploadedFile::fake()->image('transfer.png'),
        ]);
    }

    public function test_account_reason_and_one_to_three_valid_images_are_required(): void
    {
        $this->actingAs($this->buyer)->get(route('refunds.create', ['akun', $this->transaction->id]))
            ->assertOk()->assertViewHas('reasonCodes', RefundRequest::REASONS)
            ->assertViewHas('refundAmount', 77001)->assertViewHas('refundPercent', 100);

        $this->post($this->accountRequestUrl(), ['reason' => self::REASON, 'agree' => '1'] + self::BANK)
            ->assertSessionHasErrors(['reason_code', 'evidence']);

        $this->post($this->accountRequestUrl(), [
            'reason_code' => 'changed_mind',
            'evidence' => [UploadedFile::fake()->create('login.pdf'), UploadedFile::fake()->image('besar.png')->size(5121)],
        ] + $this->accountPayload())->assertSessionHasErrors(['reason_code', 'evidence.0', 'evidence.1']);

        $this->post($this->accountRequestUrl(), [
            'evidence' => array_map(fn ($index) => UploadedFile::fake()->image("bukti-{$index}.png"), range(1, 4)),
        ] + $this->accountPayload())->assertSessionHasErrors('evidence');
        $this->assertDatabaseCount('refund_requests', 0);

        $this->post($this->accountRequestUrl(), $this->accountPayload())->assertRedirect(route('refunds.index'));
        $refund = RefundRequest::sole();
        $this->assertSame('Tidak bisa login', $refund->reasonLabel());
        $this->assertSame(77001, $refund->amount);
        $this->assertStringStartsWith("refund-evidence/{$refund->id}/", $refund->evidence_paths[0]);
        Storage::disk('local')->assertExists($refund->evidence_paths[0]);
    }

    public function test_paid_account_window_expires_after_three_days(): void
    {
        $this->transaction->update(['paid_at' => now()->subDays(3)->subSecond()]);
        $this->actingAs($this->buyer)->post($this->accountRequestUrl(), $this->accountPayload())->assertSessionHas('error');
        $this->assertDatabaseCount('refund_requests', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public static function jokiStatuses(): array
    {
        return [
            'queued' => ['queued', 100, 77001],
            'assigned' => ['assigned', 100, 77001],
            'in progress' => ['in_progress', 50, 38500],
            'awaiting confirmation' => ['awaiting_confirmation', 50, 38500],
            'disputed' => ['disputed', 50, 38500],
            'completed' => ['completed', 0, 0],
            'cancelled' => ['cancelled', 0, 0],
        ];
    }

    #[DataProvider('jokiStatuses')]
    public function test_joki_refund_uses_status_and_rounds_down(string $status, int $percent, int $amount): void
    {
        $order = $this->jokiOrder($status);
        $this->actingAs($this->buyer)->get(route('refunds.create', ['joki', $order->id]))
            ->assertOk()->assertViewHas('reasonCodes', [])->assertViewHas('refundAmount', $amount)->assertViewHas('refundPercent', $percent);

        $response = $this->post(route('refunds.store', ['joki', $order->id]), [
            'reason' => 'Pembeli mengajukan pembatalan', 'agree' => '1',
        ] + self::BANK);

        if ($percent === 0) {
            $response->assertSessionHas('error');
            $this->assertDatabaseCount('refund_requests', 0);
        } else {
            $response->assertRedirect(route('refunds.index'));
            $this->assertSame($amount, RefundRequest::sole()->amount);
        }
    }

    public function test_store_fault_recalculates_to_full_refund(): void
    {
        config(['store.joki_refund_started_percent' => 35]);
        $order = $this->jokiOrder('disputed');
        $refund = RefundService::request($order, $this->buyer, ['reason' => 'Kesalahan penjoki'] + self::BANK);
        $this->assertSame(26950, $refund->amount);

        $this->actingAs($this->admin)->post(route('admin.refunds.approve', $refund), ['store_fault' => '1'])->assertSessionHas('success');
        $this->assertTrue($refund->fresh()->store_fault);
        $this->assertSame(77001, $refund->fresh()->amount);
        $this->assertSame('refund_pending', $order->fresh()->payment_status);
    }

    public function test_admin_initiation_moves_both_order_types_and_is_idempotent(): void
    {
        $accountRefund = RefundService::adminInitiated($this->transaction, $this->admin, self::REASON);
        $this->assertSame('refund_pending', $this->transaction->fresh()->status);
        $this->assertSame('paid', $this->transaction->fresh()->status_before_refund);
        $this->assertSame(77001, $this->transaction->fresh()->refund_amount);
        $this->assertTrue($accountRefund->is(RefundService::adminInitiated($this->transaction, $this->admin, self::REASON)));

        $order = $this->jokiOrder('in_progress');
        $refund = RefundService::adminInitiated($order, $this->admin, 'Dibatalkan oleh toko');
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('refund_pending', $order->fresh()->payment_status);
        $this->assertSame(77001, $refund->amount);
        $this->assertTrue($refund->is(RefundService::adminInitiated($order, $this->admin, 'Dibatalkan oleh toko')));
        $this->assertDatabaseCount('refund_requests', 2);
    }

    public function test_database_rejects_duplicate_open_key_and_closing_releases_it(): void
    {
        $order = $this->jokiOrder('queued');
        $refund = RefundService::request($order, $this->buyer, ['reason' => 'Mohon proses refund'] + self::BANK);
        $key = JokiOrder::class . ':' . $order->id;
        $this->assertSame($key, $refund->open_key);

        try {
            DB::table('refund_requests')->insert([
                'user_id' => $this->buyer->id, 'refundable_type' => JokiOrder::class, 'refundable_id' => $order->id,
                'open_key' => $key, 'status' => 'approved', 'initiated_by' => 'admin', 'amount' => 77001,
            ]);
            $this->fail('Indeks unik harus menolak pengajuan aktif ganda.');
        } catch (UniqueConstraintViolationException $e) {
            $this->assertStringContainsString('refund_requests_open_key_unique', $e->getMessage());
        }

        RefundService::reject($refund, $this->admin, 'Permintaan refund ditolak');
        $this->assertNull($refund->fresh()->open_key);
        $this->assertSame($key, RefundService::request($order, $this->buyer, ['reason' => 'Mohon tinjau kembali'] + self::BANK)->open_key);
    }

    public function test_transfer_requires_exclusive_claim_cleans_failed_proof_and_avoids_double_completion(): void
    {
        $refund = $this->approvedAccountRefund();
        $other = User::factory()->create()->assignRole('Administrator');

        $this->complete($refund, $this->admin)->assertSessionHas('error', 'Ambil tugas transfer dulu');
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->post(route('admin.refunds.claim', $refund))->assertSessionHas('success');
        $claimedAt = $refund->fresh()->claimed_at;
        $this->travel(1)->hours();
        $this->post(route('admin.refunds.claim', $refund))->assertSessionHas('success');
        $this->assertTrue($claimedAt->equalTo($refund->fresh()->claimed_at));

        $this->actingAs($other)->post(route('admin.refunds.claim', $refund))->assertSessionHas('error');
        $this->post(route('admin.refunds.release', $refund))->assertSessionHas('error');
        $this->complete($refund, $other)->assertSessionHas('error');
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->actingAs($this->admin)->post(route('admin.refunds.release', $refund))->assertSessionHas('success');
        $this->assertNull($refund->fresh()->claimed_by);
        $this->actingAs($other)->post(route('admin.refunds.claim', $refund))->assertSessionHas('success');

        $this->complete($refund, $other)->assertSessionHas('success');
        $refund->refresh();
        $this->assertSame('completed', $refund->status);
        $this->assertSame($other->id, $refund->completed_by);
        $this->assertNull($refund->open_key);
        $this->complete($refund, $other)->assertSessionHas('error');
        $this->assertSame([$refund->transfer_proof_path], Storage::disk('local')->allFiles());
    }

    public function test_bank_details_keep_the_first_completion_time(): void
    {
        $refund = RefundService::adminInitiated($this->transaction, $this->admin, self::REASON);
        $this->actingAs($this->admin)->post(route('admin.refunds.claim', $refund))->assertSessionHas('error');
        $this->assertNull($refund->fresh()->bank_completed_at);

        $this->travel(2)->hours();
        $first = RefundService::updateBank($refund, self::BANK, $this->buyer)->fresh();
        $this->travel(2)->hours();
        $updated = RefundService::updateBank($refund, ['bank_name' => 'Mandiri'] + self::BANK, $this->buyer)->fresh();
        $this->assertSame('Mandiri', $updated->bank_name);
        $this->assertTrue($first->bank_completed_at->equalTo($updated->bank_completed_at));
        $this->assertTrue($first->deadline()->equalTo($updated->deadline()));
    }

    public function test_buyer_evidence_is_deleted_when_database_change_rolls_back(): void
    {
        Event::listen('eloquent.updated: ' . RefundRequest::class, function (RefundRequest $refund) {
            if ($refund->isDirty('evidence_paths')) {
                throw new \DomainException('Gagal menyimpan bukti pembeli.');
            }
        });

        $this->actingAs($this->buyer)->post($this->accountRequestUrl(), $this->accountPayload())->assertSessionHas('error');
        $this->assertDatabaseCount('refund_requests', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_paid_refund_quarantines_account_until_the_admin_secures_it(): void
    {
        $refund = $this->approvedAccountRefund();
        RefundService::claim($refund, $this->admin);
        $this->complete($refund, $this->admin)->assertSessionHas('success');
        $this->account->refresh();
        $this->assertSame('sold', $this->account->status);
        $this->assertNotNull($this->account->quarantined_at);
        $this->assertNull($this->account->secured_at);

        $this->postJson(route('my-account.store'), [
            'id' => $this->account->id, 'mode_form' => 'Edit', 'game_id' => $this->account->game_id,
            'harga_jual' => 75000, 'status' => 'ready', 'quarantined_at' => null,
        ])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame('sold', $this->account->fresh()->status);
        $this->post(route('admin.refunds.secure', $refund), ['password_changed' => '1'])
            ->assertSessionHasErrors(['email_changed', 'recovery_checked']);

        $this->post(route('admin.refunds.secure', $refund), [
            'password_changed' => '1', 'email_changed' => '1', 'recovery_checked' => '1', 'note' => 'Akses pemilik lama sudah dicabut.',
        ])->assertSessionHas('success');
        $this->account->refresh();
        $this->assertSame('ready', $this->account->status);
        $this->assertNull($this->account->quarantined_at);
        $this->assertNotNull($this->account->secured_at);
        $this->assertSame($this->admin->id, $this->account->secured_by);

        $oldInvoice = Transaction::create([
            'akun_game_id' => $this->account->id, 'user_id' => User::factory()->create()->id,
            'transaction_id' => 'INV-LATE-PREVIOUS-SALE', 'status' => 'expired', 'amount' => 75000,
        ]);
        $oldInvoice->created_at = now()->subDay();
        $oldInvoice->save();
        $this->assertSame('exception', $oldInvoice->markPaid(['paid_amount' => 75000]));
        $this->assertSame('refund_pending', $oldInvoice->fresh()->status);
        $this->assertSame('ready', $this->account->fresh()->status);
    }

    public function test_late_paid_exception_is_automatically_refunded_after_commit_once(): void
    {
        $this->transaction->update(['status' => 'expired', 'paid_at' => null]);
        $payment = ['paid_amount' => 77001, 'paid_at' => now()->subDays(5)];

        DB::transaction(function () use ($payment) {
            $this->assertSame('exception', $this->transaction->markPaid($payment));
            $this->assertSame('exception', $this->transaction->fresh()->status);
            $this->assertDatabaseCount('refund_requests', 0);
            $this->assertDatabaseCount('notifications', 0);
        });

        $refund = RefundRequest::sole();
        $this->assertSame('approved', $refund->status);
        $this->assertSame('admin', $refund->initiated_by);
        $this->assertNull($refund->reviewed_by);
        $this->assertNull($refund->evidence_paths);
        $this->assertSame('Otomatis: pembayaran masuk setelah akun terjual', $refund->admin_note);
        $this->assertSame(77001, $refund->amount);
        $this->assertSame('refund_pending', $this->transaction->fresh()->status);
        $this->assertSame('exception', $this->transaction->fresh()->status_before_refund);
        $this->assertStringContainsString('lengkapi data rekening', $this->buyer->notifications()->sole()->data['message']);

        $this->transaction->markPaid($payment);
        RefundService::autoApproveException($this->transaction);
        $this->assertDatabaseCount('refund_requests', 1);
        $this->assertSame(1, $this->buyer->notifications()->count());
        $this->assertSame(1, $this->admin->notifications()->count());

        RefundService::updateBank($refund, self::BANK, $this->buyer);
        RefundService::claim($refund, $this->admin);
        $this->complete($refund, $this->admin)->assertSessionHas('success');
        $this->assertNull($this->account->fresh()->quarantined_at);
    }

    public function test_only_first_paid_success_view_sets_credentials_timestamp(): void
    {
        $url = route('payment.success', $this->transaction->id);
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->assertNull($this->transaction->fresh()->credentials_viewed_at);

        $this->actingAs($this->buyer)->get($url)->assertOk();
        $firstView = $this->transaction->fresh()->credentials_viewed_at;
        $this->assertNotNull($firstView);
        $this->travel(1)->hours();
        $this->get($url)->assertOk();
        $this->assertTrue($firstView->equalTo($this->transaction->fresh()->credentials_viewed_at));
    }

    public function test_evidence_requires_ownership_or_permission_and_missing_index_is_404(): void
    {
        $this->actingAs($this->buyer)->post($this->accountRequestUrl(), $this->accountPayload())->assertRedirect(route('refunds.index'));
        $refund = RefundRequest::sole();
        $url = route('refunds.evidence', [$refund, 0]);

        $this->get($url)->assertOk();
        $this->get(route('refunds.evidence', [$refund, 1]))->assertNotFound();
        $this->actingAs($this->admin)->get($url)->assertOk();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    }

    public function test_worker_cannot_transition_order_while_refund_is_open(): void
    {
        $order = $this->jokiOrder('assigned');
        $worker = User::factory()->create()->assignRole(Role::findOrCreate('Joki', 'web'));
        $worker->givePermissionTo(Permission::findOrCreate('read joki/orders', 'web'));
        $order->update(['assigned_user_id' => $worker->id]);
        $refund = RefundService::request($order, $this->buyer, ['reason' => 'Mohon proses refund'] + self::BANK);

        $url = route('admin.joki-orders.start', $order);
        $this->actingAs($worker)->post($url)->assertSessionHas('error', 'Pesanan sedang dalam proses refund');
        $this->assertSame('assigned', $order->fresh()->status);

        RefundService::reject($refund, $this->admin, 'Pengajuan refund ditolak');
        $this->post($url)->assertSessionHas('success');
        $this->assertSame('in_progress', $order->fresh()->status);
    }

    public function test_legacy_finance_routes_are_removed(): void
    {
        foreach (['request', 'confirm', 'cancel'] as $action) {
            $this->assertFalse(Route::has("finance.refund.{$action}"));
            $this->actingAs($this->admin)->post("/finance/refund/{$this->transaction->id}/{$action}")->assertNotFound();
        }
        $this->assertTrue(Route::has('finance.detail'));
    }

    // Audit Claude: halaman admin merender setiap tahap baru (klaim, karantina) tanpa error
    public function test_admin_refund_page_renders_claim_and_quarantine_states(): void
    {
        $refund = $this->approvedAccountRefund();
        $page = fn () => $this->actingAs($this->admin)->get(route('admin.refunds.show', $refund))->assertOk();

        $page()->assertSee(route('admin.refunds.claim', $refund), false)->assertDontSee(route('admin.refunds.complete', $refund), false);

        $other = User::factory()->create(['name' => 'Admin Lain'])->assignRole('Administrator');
        RefundService::claim($refund, $other);
        $page()->assertSeeText('Admin Lain')->assertDontSee(route('admin.refunds.complete', $refund), false);

        RefundService::release($refund, $other);
        RefundService::claim($refund, $this->admin);
        $page()->assertSee(route('admin.refunds.complete', $refund), false)->assertSee(route('admin.refunds.release', $refund), false);

        $this->complete($refund, $this->admin)->assertSessionHas('success');
        $page()->assertSee(route('admin.refunds.secure', $refund), false);
    }
}
