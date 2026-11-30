<?php

namespace Tests\Feature\Payment;

use App\Http\Controllers\PaymentPageController;
use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Payments\XenditPayments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Xendit\Invoice\InvoiceApi;

class DirectPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://api.xendit.co/v3/payment_requests';

    private int $gameId;
    private int $accountId;
    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'xendit.api_url' => 'https://api.xendit.co',
            'xendit.direct_checkout' => true,
            'xendit.secret_key' => 'xnd_development_test',
        ]);
        Http::preventStrayRequests();
        $this->mock(InvoiceApi::class);
        $this->buyer = User::factory()->create();
        $this->actingAs($this->buyer);
        $this->gameId = DB::table('kategori_game')->insertGetId(['name' => 'Game', 'code' => 'G1']);
        $this->accountId = DB::table('akun_game')->insertGetId([
            'game_id' => $this->gameId, 'judul' => 'Akun Test', 'harga_jual' => 50000, 'status' => 'ready',
        ]);
    }

    private function checkout(array $fields): TestResponse
    {
        return $this->post(route('payment.create', $this->accountId), $fields);
    }

    private function pending(): Transaction
    {
        DB::table('akun_game')->where('id', $this->accountId)->update(['status' => 'pending']);

        return Transaction::create([
            'user_id' => $this->buyer->id, 'akun_game_id' => $this->accountId, 'transaction_id' => 'INV-DIRECT',
            'payment_channel' => 'QRIS', 'xendit_payment_request_id' => 'pr-test',
            'status' => 'pending', 'amount' => 50000, 'expired_at' => now()->addMinutes(5),
        ]);
    }

    public function test_qris_checkout_sends_locked_amount_and_expiry_and_reuses_payment_link(): void
    {
        $actions = [['type' => 'PRESENT_TO_CUSTOMER', 'descriptor' => 'QR_STRING', 'value' => 'test-qr']];
        Http::fake([self::API => Http::response(['payment_request_id' => 'pr-qris', 'actions' => $actions], 201)]);

        $response = $this->checkout(['channel' => 'QRIS', 'amount' => 1]);
        $tx = Transaction::firstOrFail();
        $url = url("/bayar/akun/{$tx->id}");
        $response->assertRedirect($url);
        $this->assertSame($url, $tx->payment_link);
        $this->assertSame('QRIS', $tx->payment_channel);
        $this->assertSame('pr-qris', $tx->xendit_payment_request_id);
        $this->assertEquals($actions, $tx->payment_action);
        $this->assertDatabaseHas('akun_game', ['id' => $this->accountId, 'status' => 'pending']);

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::API
            && $r->hasHeader('api-version', '2024-11-11')
            && $r->hasHeader('Authorization', 'Basic '.base64_encode('xnd_development_test:'))
            && $r['reference_id'] === $tx->transaction_id && $r['request_amount'] === 50000
            && $r['channel_code'] === 'QRIS' && $r['type'] === 'PAY' && $r['country'] === 'ID' && $r['currency'] === 'IDR'
            && $r['channel_properties'] === ['expires_at' => $tx->expired_at->utc()->format('Y-m-d\TH:i:s\Z')]);

        $this->checkout(['channel' => 'QRIS'])->assertRedirect($url);
        Http::assertSentCount(1);
    }

    public function test_joki_va_checkout_uses_store_name_and_order_reference(): void
    {
        $service = DB::table('list_jokis')->insertGetId(['game_id' => $this->gameId, 'judul' => 'Joki Test', 'harga' => 75000]);
        config(['store.name' => 'Toko Test']);
        Http::fake([
            self::API => Http::response(['payment_request_id' => 'pr-va', 'actions' => []], 201),
            self::API.'/pr-va/cancel' => Http::response(['status' => 'CANCELED']),
        ]);

        $response = $this->post(route('joki-orders.store', $service), ['channel' => 'BCA_VIRTUAL_ACCOUNT', 'game_user_id' => 'player']);
        $order = JokiOrder::firstOrFail();
        $response->assertRedirect(url("/bayar/joki/{$order->id}"));
        $this->assertSame('pr-va', $order->xendit_payment_request_id);
        Http::assertSent(fn (Request $r) => $r['reference_id'] === $order->order_number && $r['request_amount'] === 75000
            && $r['channel_code'] === 'BCA_VIRTUAL_ACCOUNT' && $r['channel_properties']['display_name'] === 'Toko Test');

        $this->post(route('joki-orders.cancel', $order))->assertSessionHas('success');
        $this->assertSame('cancelled', $order->fresh()->payment_status);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::API.'/pr-va/cancel');
    }

    public function test_joki_create_failure_closes_order_and_expiry_cancels_an_existing_request(): void
    {
        $service = DB::table('list_jokis')->insertGetId(['game_id' => $this->gameId, 'judul' => 'Joki Test', 'harga' => 75000]);
        Http::fake([
            self::API => Http::sequence()->push([], 500)->push(['payment_request_id' => 'pr-joki'], 201),
            self::API.'/pr-joki/cancel' => Http::response(['status' => 'CANCELED']),
        ]);
        $url = route('joki-orders.store', $service);
        $input = ['channel' => 'QRIS', 'game_user_id' => 'player'];
        $this->post($url, $input)->assertSessionHas('error', 'Gagal membuat pembayaran. Silakan coba lagi atau pilih metode lain.');
        $this->assertDatabaseHas('joki_orders', ['payment_status' => 'expired', 'status' => 'cancelled']);

        $this->post($url, $input)->assertSessionHasNoErrors();
        $order = JokiOrder::where('xendit_payment_request_id', 'pr-joki')->firstOrFail();
        $order->update(['expired_at' => now()->subMinute()]);
        $this->assertSame(1, JokiOrder::expireStalePayments());
        $this->assertSame('expired', $order->fresh()->payment_status);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === self::API.'/pr-joki/cancel');
        Http::assertSentCount(3);
    }

    public function test_invalid_channel_or_ovo_phone_is_rejected_before_creating_payment(): void
    {
        Http::fake(['api.xendit.co/*' => Http::response()]);
        $this->checkout(['channel' => 'UNKNOWN'])->assertSessionHasErrors('channel');
        $this->checkout(['channel' => 'OVO'])->assertSessionHasErrors('ovo_phone');
        $this->checkout(['channel' => 'OVO', 'ovo_phone' => 'not-a-number'])->assertSessionHasErrors('ovo_phone');
        $this->assertNull(session()->getOldInput('ovo_phone'));
        Http::assertNothingSent();
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_below_minimum_does_not_lock_account(): void
    {
        Http::fake(['api.xendit.co/*' => Http::response()]);
        DB::table('akun_game')->where('id', $this->accountId)->update(['harga_jual' => 9999]);
        $this->checkout(['channel' => 'BCA_VIRTUAL_ACCOUNT'])
            ->assertSessionHasErrors(['channel' => 'Nominal di bawah minimum untuk metode ini']);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseHas('akun_game', ['id' => $this->accountId, 'status' => 'ready']);
        Http::assertNothingSent();
    }

    public function test_ovo_uses_normalized_phone_and_absolute_return_urls(): void
    {
        Http::fake([self::API => Http::response(['payment_request_id' => 'pr-ovo'], 201)]);
        $response = $this->checkout(['channel' => 'OVO', 'ovo_phone' => '08123456789']);
        $tx = Transaction::firstOrFail();
        $url = route('payment.pay', ['akun', $tx->id]);
        $response->assertRedirect($url);
        $this->assertSame([], $tx->payment_action);
        Http::assertSent(fn (Request $r) => $r['channel_properties']['account_mobile_number'] === '+628123456789'
            && $r['channel_properties']['success_return_url'] === $url && $r['channel_properties']['failure_return_url'] === $url);
    }

    public function test_create_failure_expires_transaction_and_releases_account(): void
    {
        Http::fake(['api.xendit.co/*' => Http::response(['message' => 'gateway error'], 500)]);
        $this->checkout(['channel' => 'QRIS'])->assertSessionHas('error', 'Gagal membuat pembayaran. Silakan coba lagi atau pilih metode lain.');
        $this->assertDatabaseHas('transactions', ['status' => 'expired', 'xendit_payment_request_id' => null]);
        $this->assertDatabaseHas('akun_game', ['id' => $this->accountId, 'status' => 'ready']);
    }

    public static function invoiceChannels(): array
    {
        return [['', true], ['OVO', false]];
    }

    #[DataProvider('invoiceChannels')]
    public function test_invoice_fallback(string $channel, bool $enabled): void
    {
        config(['xendit.direct_checkout' => $enabled]);
        Http::fake(['api.xendit.co/*' => Http::response()]);
        $url = 'https://checkout.example.test/legacy';
        app(InvoiceApi::class)->shouldReceive('createInvoice')->once()->andReturn(['id' => 'inv-old', 'invoice_url' => $url]);
        $this->checkout(['channel' => $channel])->assertRedirect($url);
        $tx = Transaction::firstOrFail();
        $this->get(route('payment.pay', ['akun', $tx->id]))->assertRedirect($url);
        Http::assertNothingSent();
    }

    public function test_only_the_owner_sees_confirmation_when_reopening_a_paid_account_bill(): void
    {
        Http::fake(['api.xendit.co/*' => Http::response()]);
        $tx = $this->pending();
        $url = url("/bayar/akun/{$tx->id}");
        $this->actingAs(User::factory()->create());
        $this->get($url)->assertForbidden();
        $this->getJson($url.'/status')->assertForbidden();
        $this->post($url.'/simulasi')->assertForbidden();

        $tx->update(['status' => 'paid']);
        DB::table('akun_game')->where('id', $this->accountId)->update(['status' => 'sold']);
        $checkout = route('payment.checkout', $this->accountId);
        $this->get($url)->assertForbidden();
        $this->get($checkout)->assertRedirect(route('account.detail', $this->accountId));
        $this->checkout(['channel' => 'QRIS'])->assertRedirect(route('account.detail', $this->accountId));

        $this->actingAs($this->buyer)->get($checkout)->assertRedirect($url);
        $this->checkout(['channel' => 'QRIS'])->assertRedirect($url);
        $this->get(route('payment.failed', $tx->id))->assertRedirect($url);
        $this->post($url.'/simulasi')->assertRedirect($url);
        $this->get($url)->assertOk()->assertSeeText('Pesanan ini sudah dibayar')
            ->assertSeeText($tx->transaction_id)->assertSeeText('Akun Test')->assertSeeText('Rp 50.000')
            ->assertSee(route('payment.success', $tx->id))->assertDontSee('data-qr-string')
            ->assertDontSeeText('Ganti metode pembayaran')->assertDontSeeText('Simulasikan pembayaran berhasil');
        $this->assertDatabaseCount('transactions', 1);
        Http::assertNothingSent();
    }

    public function test_paid_joki_bill_uses_payment_status_and_refunded_bill_opens_order_detail(): void
    {
        $service = DB::table('list_jokis')->insertGetId(['game_id' => $this->gameId, 'judul' => 'Joki Test', 'harga' => 75000]);
        Http::fake([self::API => Http::response(['payment_request_id' => 'pr-va', 'actions' => []], 201)]);
        $this->post(route('joki-orders.store', $service), ['channel' => 'BCA_VIRTUAL_ACCOUNT', 'game_user_id' => 'player']);
        $order = JokiOrder::firstOrFail();
        $order->update(['payment_status' => 'paid', 'status' => 'queued']);
        $url = route('payment.pay', ['joki', $order->id]);
        $detail = route('joki-orders.show', $order);

        $this->post($url.'/simulasi')->assertRedirect($url);
        $this->get($url)->assertOk()->assertSeeText('Pesanan ini sudah dibayar')
            ->assertSeeText($order->order_number)->assertSeeText('Joki Test')->assertSeeText('Rp 75.000')
            ->assertSee($detail)->assertDontSeeText('Cara membayar');
        $order->update(['payment_status' => 'refund_pending']);
        $this->get($url)->assertRedirect($detail);
        $this->assertDatabaseCount('joki_orders', 1);
        Http::assertSentCount(1);
    }

    public function test_pending_owner_receives_the_payment_view_contract(): void
    {
        $tx = $this->pending();
        $actions = [['type' => 'PRESENT_TO_CUSTOMER', 'descriptor' => 'QR_STRING', 'value' => 'test-qr']];
        $tx->update(['payment_action' => $actions]);
        $view = \Mockery::mock(\Illuminate\Contracts\View\View::class);
        View::shouldReceive('make')->once()->with('payment.pay', \Mockery::on(function (array $data) use ($tx, $actions) {
            $this->assertEquals([
                'kind' => 'akun', 'number' => $tx->transaction_id, 'itemTitle' => 'Akun Test', 'amount' => 50000,
                'expiresAt' => $tx->fresh()->expired_at, 'channel' => config('xendit.channels.QRIS') + ['code' => 'QRIS'],
                'actions' => $actions, 'action' => $actions[0], 'canSimulate' => true,
                'simulateUrl' => route('payment.pay.simulate', ['akun', $tx->id]),
                'statusUrl' => route('payment.pay.status', ['akun', $tx->id]), 'detailUrl' => route('payment.success', $tx->id),
                'cancelUrl' => route('payment.cancel', $tx->id), 'otherMethodUrl' => route('payment.checkout', $tx->akun_game_id), 'ewalletTestHint' => null,
            ], $data);

            return true;
        }), [])->andReturn($view);

        $this->assertSame($view, app(PaymentPageController::class)->show('akun', $tx->id));
    }

    public function test_polling_ignores_failure_and_mismatches_then_marks_verified_payment_paid(): void
    {
        $tx = $this->pending();
        $payment = [
            'status' => 'SUCCEEDED', 'reference_id' => $tx->transaction_id, 'currency' => 'IDR', 'request_amount' => 50000,
            'payment_request_id' => 'pr-test', 'latest_payment_id' => 'py-test', 'channel_code' => 'QRIS', 'actions' => [],
        ];
        Http::fake([self::API.'/pr-test' => Http::sequence()
            ->push([], 500)->push(['request_amount' => 49999] + $payment)
            ->push(['currency' => 'USD'] + $payment)->push(['reference_id' => 'INV-OTHER'] + $payment)->push($payment)]);
        $url = route('payment.pay.status', ['akun', $tx->id]);
        for ($i = 0; $i < 4; $i++) {
            $this->getJson($url)->assertOk()->assertExactJson(['status' => 'pending', 'redirect' => null]);
            $this->assertSame('pending', $tx->fresh()->status);
        }

        $this->getJson($url)->assertOk()->assertExactJson(['status' => 'paid', 'redirect' => route('payment.success', $tx->id)]);
        $tx->refresh();
        $this->assertSame(50000, $tx->paid_amount);
        $this->assertSame('QRIS', $tx->payment_method);
        $this->assertSame('py-test', $tx->payment_details['latest_payment_id']);
        $this->assertArrayNotHasKey('actions', $tx->payment_details);
        $this->assertDatabaseHas('akun_game', ['id' => $this->accountId, 'status' => 'sold']);
        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && $r->url() === self::API.'/pr-test');
    }

    public function test_simulation_requires_development_key_nonproduction_and_pending_request(): void
    {
        $tx = $this->pending();
        $url = route('payment.pay.simulate', ['akun', $tx->id]);
        Http::fake([self::API.'/pr-test/simulate' => Http::response(['status' => 'PENDING'])]);
        config(['xendit.secret_key' => 'live-test']);
        $this->post($url)->assertNotFound();
        config(['xendit.secret_key' => 'xnd_development_test']);
        $this->app['env'] = 'production';
        $this->withSession(['_token' => 'csrf-test'])->post($url, ['_token' => 'csrf-test'])->assertNotFound();
        $this->app['env'] = 'testing';
        $this->post($url)->assertSessionHas('success', 'Simulasi pembayaran dikirim. Status akan berubah dalam beberapa detik.');
        $this->assertSame('pending', $tx->fresh()->status);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->data() === ['amount' => 50000]);
        $tx->update(['status' => 'cancelled']);
        $this->post($url)->assertNotFound();
        $tx->update(['status' => 'pending', 'xendit_payment_request_id' => null]);
        $this->post($url)->assertNotFound();
        Http::assertSentCount(1);
    }

    public function test_cancel_failure_does_not_reopen_a_cancelled_transaction(): void
    {
        $tx = $this->pending();
        Http::fake([self::API.'/pr-test/cancel' => Http::response([], 500)]);
        $this->post(route('payment.cancel', $tx->id))->assertSessionHas('success');
        $this->assertSame('cancelled', $tx->fresh()->status);
        $this->assertDatabaseHas('akun_game', ['id' => $this->accountId, 'status' => 'ready']);
        $this->assertFalse($tx->markExpired());
        Http::assertSentCount(1);
    }

    public function test_expiry_cancels_only_after_commit(): void
    {
        $tx = $this->pending();
        $tx->update(['expired_at' => now()->subMinute()]);
        Http::fake([self::API.'/pr-test/cancel' => Http::response(['status' => 'CANCELED'])]);

        DB::transaction(function () {
            $this->assertSame(1, Transaction::expireStalePending());
            Http::assertNothingSent();
        });
        Http::assertSentCount(1);
        $this->assertSame('expired', $tx->fresh()->status);
    }

    public function test_primary_action_follows_descriptor_priority(): void
    {
        $actions = [];
        $this->assertNull(XenditPayments::primaryAction($actions));
        foreach (['WEB_URL', 'DEEPLINK_URL', 'VIRTUAL_ACCOUNT_NUMBER', 'QR_STRING'] as $descriptor) {
            $action = ['descriptor' => $descriptor, 'value' => 'test'];
            $actions[] = $action;
            $this->assertSame($action, XenditPayments::primaryAction($actions));
        }
    }

    // Xendit Simulate Payment API hanya mendukung VA/OTC/QR; e-wallet tidak menampilkan tombol simulasi.
    public function test_ewallet_bills_hide_simulation_and_show_sandbox_hint(): void
    {
        Http::fake();
        $tx = $this->pending();
        $url = route('payment.pay', ['akun', $tx->id]);

        $this->actingAs($this->buyer)->get($url)->assertOk()->assertSee($url.'/simulasi', false);

        foreach (['OVO' => 'berhasil otomatis', 'DANA' => 'halaman simulasi Xendit', 'SHOPEEPAY' => 'halaman simulasi Xendit'] as $channel => $hint) {
            $tx->update(['payment_channel' => $channel]);
            $this->get($url)->assertOk()->assertDontSee($url.'/simulasi', false)->assertSeeText($hint);
            $this->post($url.'/simulasi')->assertNotFound();
        }
        Http::assertNothingSent();
    }
}
