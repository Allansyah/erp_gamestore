<?php

namespace Tests\Feature\Config;

use App\Models\JokiOrder;
use App\Models\RefundRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Services\RefundService;
use App\Support\Finance\FinanceMetrics;
use App\Support\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Xendit\Invoice\InvoiceApi;

class StoreSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const BILL_URL = 'https://checkout-staging.xendit.co/setting-test';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'xendit.direct_checkout' => true,
            'xendit.secret_key' => 'xnd_development_settings_test',
            'xendit.webhook_verification_token' => 'settings-test-token',
        ]);
        Http::preventStrayRequests();
        $this->mock(InvoiceApi::class);
        $this->owner = $this->userWithRole('Superuser');
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create()->assignRole(Role::findOrCreate($role, 'web'));
    }

    private function catalog(): array
    {
        $game = DB::table('kategori_game')->insertGetId(['name' => 'Game', 'code' => 'SET']);
        $account = DB::table('akun_game')->insertGetId([
            'game_id' => $game, 'judul' => 'Akun Test', 'harga_jual' => 50000, 'status' => 'ready',
        ]);
        $service = DB::table('list_jokis')->insertGetId([
            'game_id' => $game, 'judul' => 'Jasa Test', 'harga' => 75000, 'status' => 'ready', 'is_active' => true,
        ]);

        return [$account, $service];
    }

    public function test_falls_back_to_deployment_defaults_and_preserves_stored_null(): void
    {
        config(['store.whatsapp' => '6281234567890', 'store.email' => 'support@example.test', 'store.refund_review_hours' => 20]);
        $this->assertSame('6281234567890', StoreSettings::get('contact.whatsapp'));
        $this->assertSame('support@example.test', StoreSettings::get('contact.email'));
        $this->assertSame(20, StoreSettings::all()['rules.refund_review_hours']);
        $this->assertSame(JokiOrder::AUTO_COMPLETE_DAYS, StoreSettings::get('rules.joki_auto_complete_days'));
        $this->assertSame(config('xendit.channels'), StoreSettings::enabledChannels());

        StoreSettings::set(['contact.email' => null, 'contact.whatsapp' => '081234567890'], $this->owner);
        $this->assertNull(StoreSettings::get('contact.email'));
        $this->assertSame('081234567890', StoreSettings::get('contact.whatsapp'));
        $this->get(route('policy.help'))->assertOk()->assertDontSee('support@example.test')->assertSee('081234567890');
    }

    #[DataProvider('invalidSettings')]
    public function test_validates_types_ranges_and_known_keys_before_writing(string $key, mixed $value, string $error): void
    {
        try {
            StoreSettings::set([$key => $value, 'banner.enabled' => true], $this->owner);
            $this->fail('Pengaturan tidak valid berhasil disimpan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($error, $e->errors());
        }

        $this->assertDatabaseCount('settings', 0);
        $this->assertDatabaseMissing('activity_log', ['log_name' => 'setting']);
    }

    public static function invalidSettings(): array
    {
        return [
            ['contact.whatsapp', '+628123456789', 'contact.whatsapp'],
            ['contact.whatsapp', 628123456789, 'contact.whatsapp'],
            ['contact.email', 'email.invalid', 'contact.email'],
            ['contact.chat_hours', str_repeat('a', 41), 'contact.chat_hours'],
            ['rules.account_complaint_days', 15, 'rules.account_complaint_days'],
            ['rules.joki_refund_started_percent', -1, 'rules.joki_refund_started_percent'],
            ['rules.refund_review_hours', true, 'rules.refund_review_hours'],
            ['rules.refund_transfer_hours', 23, 'rules.refund_transfer_hours'],
            ['rules.joki_auto_complete_days', 2.5, 'rules.joki_auto_complete_days'],
            ['orders.akun_paused', 'iya', 'orders.akun_paused'],
            ['banner.text', str_repeat('x', 201), 'banner.text'],
            ['maintenance.until', 'besok', 'maintenance.until'],
            ['payments.enabled_channels', ['UNKNOWN'], 'payments.enabled_channels.0'],
            ['payments.enabled_channels', 'QRIS', 'payments.enabled_channels'],
            ['name', 'Nama Baru', 'settings'],
        ];
    }

    public function test_invalidates_cache_after_commit_and_audits_the_changes(): void
    {
        config(['store.refund_review_hours' => 24]);
        $this->assertSame(24, StoreSettings::get('rules.refund_review_hours'));
        $this->assertTrue(Cache::has('store_settings'));

        DB::transaction(function () {
            StoreSettings::set(['rules.refund_review_hours' => '12', 'orders.joki_paused' => '1'], $this->owner);
            $this->assertSame(24, StoreSettings::get('rules.refund_review_hours'));
            $this->assertTrue(Cache::has('store_settings'));
        });

        $this->assertFalse(Cache::has('store_settings'));
        $this->assertSame(12, StoreSettings::get('rules.refund_review_hours'));
        $this->assertTrue(StoreSettings::get('orders.joki_paused'));
        $this->assertDatabaseHas('settings', ['key' => 'orders.joki_paused', 'updated_by' => $this->owner->id]);
        $audit = Activity::where('log_name', 'setting')->sole();
        $this->assertTrue($audit->causer->is($this->owner));
        $this->assertEquals(['orders.joki_paused' => false, 'rules.refund_review_hours' => 24], $audit->properties['old']);
        $this->assertEquals(['orders.joki_paused' => true, 'rules.refund_review_hours' => 12], $audit->properties['attributes']);
    }

    public function test_rolling_back_settings_keeps_the_cache_and_removes_the_audit_entry(): void
    {
        $this->assertFalse(StoreSettings::get('banner.enabled'));

        try {
            DB::transaction(function () {
                StoreSettings::set(['banner.enabled' => true], $this->owner);

                throw new RuntimeException('Rollback pengaturan');
            });
            $this->fail('Transaksi seharusnya dibatalkan.');
        } catch (RuntimeException $e) {
            $this->assertSame('Rollback pengaturan', $e->getMessage());
        }

        $this->assertTrue(Cache::has('store_settings'));
        $this->assertFalse(StoreSettings::get('banner.enabled'));
        $this->assertDatabaseCount('settings', 0);
        $this->assertDatabaseMissing('activity_log', ['log_name' => 'setting']);
    }

    public function test_allows_only_owner_and_requires_password_confirmation_for_writes(): void
    {
        $url = route('settings.edit');
        foreach (['Administrator', 'Joki', 'Customer'] as $role) {
            $user = $this->userWithRole($role);
            if ($role === 'Administrator') {
                $user->givePermissionTo('update store-settings');
            }
            $this->actingAs($user)->get($url)->assertForbidden();
            $this->put($url, ['banner' => ['enabled' => true]])->assertForbidden();
        }

        $this->actingAs($this->owner)->get($url)->assertOk()
            ->assertSeeText('Toko & Kontak')->assertSeeText('Konfirmasi kata sandi')
            ->assertSeeText('Perubahan aturan hanya berlaku untuk pesanan baru')
            ->assertSeeText('Virtual Account')->assertSeeText('60 menit');

        $this->get(route('settings.edit', ['konfirmasi' => 1]))->assertRedirect(route('password.confirm'));
        $this->putJson($url, ['banner' => ['enabled' => true]])->assertStatus(423);
        $this->assertDatabaseCount('settings', 0);

        $this->withSession(['auth.password_confirmed_at' => time()])
            ->put($url, ['contact' => ['email' => 'kontak@example.test']])->assertRedirect($url);
        $this->get(route('policy.help'))->assertOk()->assertSee('mailto:kontak@example.test', false);
    }

    public function test_channel_settings_require_one_channel_and_block_new_payments(): void
    {
        [$account, $service] = $this->catalog();
        $url = route('settings.update');
        $this->actingAs($this->owner)->withSession(['auth.password_confirmed_at' => time()])
            ->putJson($url, ['payments_present' => '1'])->assertUnprocessable()->assertJsonValidationErrors('payments.enabled_channels');
        $this->put($url, ['payments' => ['enabled_channels' => ['BCA_VIRTUAL_ACCOUNT']]])->assertRedirect();
        $this->assertSame(['BCA_VIRTUAL_ACCOUNT' => config('xendit.channels.BCA_VIRTUAL_ACCOUNT')], StoreSettings::enabledChannels());

        $buyer = $this->userWithRole('Customer');
        $this->actingAs($buyer)->post(route('payment.create', $account), ['channel' => 'QRIS'])->assertSessionHasErrors('channel');
        $this->post(route('payment.create', $account))->assertSessionHasErrors('channel');
        $this->post(route('joki-orders.store', $service), ['channel' => 'QRIS', 'game_user_id' => '1234'])->assertSessionHasErrors('channel');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('joki_orders', 0);
        Http::assertNothingSent();

        $bill = Transaction::create([
            'akun_game_id' => $account, 'user_id' => $buyer->id, 'transaction_id' => 'INV-SETTINGS',
            'payment_channel' => 'QRIS', 'status' => 'pending', 'amount' => 50000, 'expired_at' => now()->addMinutes(5),
        ]);
        $this->get(route('payment.pay', ['akun', $bill->id]))->assertNotFound();
        $bill->update(['xendit_payment_request_id' => 'pr-existing']);
        $this->get(route('payment.pay', ['akun', $bill->id]))->assertOk()->assertSeeText('QRIS');
    }

    public function test_refund_eligibility_amount_and_sla_use_policies_at_checkout(): void
    {
        [$account, $service] = $this->catalog();
        $buyer = $this->userWithRole('Customer');
        $this->mock(InvoiceApi::class)->shouldReceive('createInvoice')->twice()
            ->andReturn(['id' => 'invoice-account', 'invoice_url' => self::BILL_URL],
                ['id' => 'invoice-joki', 'invoice_url' => self::BILL_URL]);

        $initial = [
            'account_complaint_days' => 4, 'joki_refund_started_percent' => 45,
            'refund_review_hours' => 12, 'refund_transfer_hours' => 36,
        ];
        StoreSettings::set(collect($initial)->mapWithKeys(fn ($value, $key) => ['rules.'.$key => $value])->all(), $this->owner);

        $this->actingAs($buyer)->post(route('payment.create', $account))->assertRedirect(self::BILL_URL);
        $this->post(route('joki-orders.store', $service), ['game_user_id' => '1234'])->assertRedirect(self::BILL_URL);
        $transaction = Transaction::sole();
        $order = JokiOrder::sole();
        $this->assertEquals($initial, $transaction->policy_snapshot);
        $this->assertEquals($initial, $order->policy_snapshot);
        $transaction->update(['status' => 'paid', 'paid_at' => now()->subDays(2)]);
        $order->update(['payment_status' => 'paid', 'status' => 'in_progress']);

        StoreSettings::set([
            'rules.account_complaint_days' => 1, 'rules.joki_refund_started_percent' => 20,
            'rules.refund_review_hours' => 6, 'rules.refund_transfer_hours' => 24,
        ], $this->owner);
        $this->assertNull(RefundService::eligibilityError($transaction, $buyer));
        $this->get(route('refunds.create', ['joki', $order->id]))->assertOk()
            ->assertViewHas('refundPercent', 45)->assertSeeText('45%')->assertSeeText('36 jam');
        $this->post(route('refunds.store', ['joki', $order->id]), [
            'reason' => 'Mohon batalkan pesanan ini', 'agree' => '1', 'bank_name' => 'Bank Test',
            'account_number' => '1234567890', 'account_holder' => 'Pembeli',
        ])->assertRedirect(route('refunds.index'));

        $refund = RefundRequest::sole();
        $this->assertSame(33750, $refund->amount);
        $this->assertEquals($refund->created_at->copy()->addHours(12), $refund->deadline());
        $this->travel(7)->hours();
        $this->assertFalse($refund->isOverdue());
        $this->assertSame(0, app(FinanceMetrics::class)->summary(now()->subDays(1), now())['daily']['actions']['refund_overdue']);

        $approved = RefundService::approve($refund, $this->owner);
        $this->assertEquals($approved->reviewed_at->copy()->addHours(36), $approved->deadline());
        $this->travel(25)->hours();
        $this->assertFalse($approved->isOverdue());
        $this->assertSame(0, app(FinanceMetrics::class)->summary(now()->subDays(1), now())['daily']['actions']['refund_overdue']);

        $order->policy_snapshot = null;
        $transaction->policy_snapshot = null;
        $this->assertSame(20, RefundService::refundPercent($order));
        $this->assertStringContainsString('1 hari', RefundService::eligibilityError($transaction, $buyer));
    }

    public function test_pauses_new_account_and_joki_orders_while_pending_bills_stay_available(): void
    {
        [$account, $service] = $this->catalog();
        $this->mock(InvoiceApi::class)->shouldReceive('createInvoice')->twice()
            ->andReturn(['id' => 'invoice-account', 'invoice_url' => self::BILL_URL],
                ['id' => 'invoice-joki', 'invoice_url' => self::BILL_URL]);

        $buyer = $this->userWithRole('Customer');
        $accountUrl = route('account.detail', $account);
        $jokiUrl = route('joki.detail', $service);
        $checkout = route('payment.checkout', $account);
        $buy = route('payment.create', $account);
        $order = route('joki-orders.store', $service);
        $jokiInput = ['game_user_id' => '1234'];

        StoreSettings::set(['orders.akun_paused' => true, 'orders.joki_paused' => true], $this->owner);
        $this->actingAs($buyer)->from($accountUrl)->get($checkout)->assertRedirect($accountUrl)
            ->assertSessionHas('error', 'Pemesanan akun sedang dijeda sementara oleh toko');
        $this->from($accountUrl)->post($buy)->assertRedirect($accountUrl)->assertSessionHas('error', 'Pemesanan akun sedang dijeda sementara oleh toko');
        $this->from($jokiUrl)->post($order, $jokiInput)->assertRedirect($jokiUrl)
            ->assertSessionHas('error', 'Pemesanan joki sedang dijeda sementara oleh toko');
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('joki_orders', 0);

        StoreSettings::set(['orders.akun_paused' => false, 'orders.joki_paused' => false], $this->owner);
        $this->post($buy)->assertRedirect(self::BILL_URL);
        $this->post($order, $jokiInput)->assertRedirect(self::BILL_URL);

        StoreSettings::set(['orders.akun_paused' => true, 'orders.joki_paused' => true, 'payments.enabled_channels' => ['QRIS']], $this->owner);
        $this->get($checkout)->assertRedirect(self::BILL_URL);
        $this->post($buy, ['channel' => 'INVOICE'])->assertRedirect(self::BILL_URL);
        $this->post($order, $jokiInput + ['channel' => 'INVOICE'])->assertRedirect(self::BILL_URL);
        $this->get(route('payment.pay', ['akun', Transaction::sole()->id]))->assertRedirect(self::BILL_URL);
        $this->get(route('payment.pay', ['joki', JokiOrder::sole()->id]))->assertRedirect(self::BILL_URL);
    }

    public function test_auto_completion_uses_the_configured_confirmation_window(): void
    {
        [, $service] = $this->catalog();
        $buyer = $this->userWithRole('Customer');
        $order = JokiOrder::create([
            'order_number' => JokiOrder::generateOrderNumber(), 'user_id' => $buyer->id, 'list_joki_id' => $service,
            'service_snapshot' => ['judul' => 'Jasa Test'], 'game_user_id' => '1234', 'amount' => 75000,
            'payment_status' => 'paid', 'status' => 'awaiting_confirmation', 'awaiting_confirmation_at' => now()->subDays(2),
        ]);

        $this->assertSame(0, JokiOrder::autoCompleteStale());
        StoreSettings::set(['rules.joki_auto_complete_days' => 1], $this->owner);
        $this->assertSame(1, JokiOrder::autoCompleteStale());
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertStringContainsString('1 hari', $order->events()->latest('id')->firstOrFail()->note);
    }

    public function test_banner_is_plain_text_and_can_be_hidden(): void
    {
        $banner = '<script>alert("toko")</script>';
        StoreSettings::set(['banner.enabled' => true, 'banner.text' => $banner], $this->owner);
        $this->get('/')->assertOk()->assertSee($banner)->assertDontSee($banner, false);

        StoreSettings::set(['banner.enabled' => false], $this->owner);
        $this->get('/')->assertOk()->assertDontSee($banner);
    }

    public function test_maintenance_blocks_storefront_and_expires_without_blocking_staff_auth_or_webhooks(): void
    {
        $this->freezeSecond();
        $url = route('settings.update');
        $this->actingAs($this->owner)->withSession(['auth.password_confirmed_at' => time()])
            ->putJson($url, ['maintenance' => ['until' => now()->addMinutes(60)->addSecond()->toIso8601String()]])
            ->assertUnprocessable()->assertJsonValidationErrors('maintenance.until');
        $this->put($url, ['maintenance_duration' => 60])->assertRedirect();
        $this->assertSame(now()->addHour()->toIso8601String(), StoreSettings::get('maintenance.until'));
        $this->get('/')->assertOk();
        $this->get($url)->assertOk()->assertSeeText('Nonaktifkan perawatan');

        $this->actingAs($this->userWithRole('Joki'))->get('/')->assertOk();
        $this->actingAs($this->userWithRole('Customer'))->get('/')->assertServiceUnavailable()->assertSeeText('Toko sedang dalam perawatan');
        $this->post(route('logout'))->assertRedirect();

        $this->get('/')->assertServiceUnavailable();
        $this->get(route('customer.orders'))->assertServiceUnavailable();
        $this->get(route('login'))->assertOk();
        $this->postJson(route('xendit.webhook'), ['external_id' => 'UNMATCHED'], ['x-callback-token' => 'settings-test-token'])
            ->assertOk()->assertJson(['status' => 'ignored']);

        $this->travel(60)->minutes();
        $this->get('/')->assertOk();
    }

    public function test_maintenance_can_be_turned_off_early(): void
    {
        $this->actingAs($this->owner)->withSession(['auth.password_confirmed_at' => time()]);
        $this->put(route('settings.update'), ['maintenance_duration' => 15])->assertRedirect();
        $this->assertNotNull(StoreSettings::get('maintenance.until'));
        $this->put(route('settings.update'), ['maintenance_duration' => 0])->assertRedirect();
        $this->assertNull(StoreSettings::get('maintenance.until'));
        $this->post(route('logout'))->assertRedirect();
        $this->get('/')->assertOk();
    }
}
