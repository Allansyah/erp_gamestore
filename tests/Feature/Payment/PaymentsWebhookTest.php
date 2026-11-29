<?php

namespace Tests\Feature\Payment;

use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentsWebhookTest extends TestCase
{
    use RefreshDatabase;

    private int $gameId;
    private Transaction $tx;

    protected function setUp(): void
    {
        parent::setUp();
        config(['xendit.webhook_verification_token' => 'token-test', 'xendit.api_url' => 'https://api.xendit.co']);
        Http::preventStrayRequests();
        Http::fake(['api.xendit.co/*' => Http::response(['status' => 'CANCELED'])]);
        $this->gameId = DB::table('kategori_game')->insertGetId(['name' => 'Game', 'code' => 'G1']);
        $account = DB::table('akun_game')->insertGetId(['game_id' => $this->gameId, 'judul' => 'Akun Test', 'status' => 'pending']);
        $this->tx = Transaction::create([
            'akun_game_id' => $account, 'user_id' => User::factory()->create()->id, 'transaction_id' => 'INV-TEST',
            'payment_channel' => 'QRIS', 'xendit_payment_request_id' => 'pr-test', 'amount' => 50000, 'status' => 'pending',
            'expired_at' => now()->addMinutes(5),
        ]);
    }

    private function webhook(array $changes = [], string $token = 'token-test', string $event = 'payment.capture'): TestResponse
    {
        return $this->postJson(route('xendit.payments.webhook'), [
            'event' => $event,
            'data' => $changes + [
                'payment_id' => 'py-test', 'payment_request_id' => 'pr-test', 'reference_id' => 'INV-TEST',
                'status' => 'SUCCEEDED', 'currency' => 'IDR', 'request_amount' => 50000, 'channel_code' => 'QRIS',
                'captures' => [
                    ['capture_amount' => 30000, 'capture_timestamp' => '2026-11-29T03:15:00Z'],
                    ['capture_amount' => 20000],
                ],
            ],
        ], ['x-callback-token' => $token]);
    }

    public function test_webhook_rejects_invalid_and_unconfigured_tokens(): void
    {
        $this->webhook(token: 'wrong')->assertUnauthorized();
        $this->webhook(token: '')->assertUnauthorized();
        config(['xendit.webhook_verification_token' => '']);
        $this->webhook()->assertStatus(503);
        $this->assertSame('pending', $this->tx->fresh()->status);
    }

    public function test_capture_uses_capture_total_and_timestamp_and_is_idempotent(): void
    {
        $this->webhook(['request_amount' => 1])->assertOk()->assertExactJson(['status' => 'paid']);
        $this->webhook()->assertOk()->assertExactJson(['status' => 'already_paid']);

        $this->tx->refresh();
        $this->assertSame('paid', $this->tx->status);
        $this->assertSame(50000, $this->tx->paid_amount);
        $this->assertSame('QRIS', $this->tx->payment_method);
        $this->assertSame('py-test', $this->tx->payment_details['payment_id']);
        $this->assertTrue($this->tx->paid_at->equalTo(Carbon::parse('2026-11-29T03:15:00Z')));
        $this->assertDatabaseHas('akun_game', ['id' => $this->tx->akun_game_id, 'status' => 'sold']);
    }

    public function test_mismatched_request_id_currency_or_amount_leaves_record_pending(): void
    {
        $this->webhook(['payment_request_id' => 'pr-other'])->assertUnprocessable();
        $this->webhook(['currency' => 'USD'])->assertUnprocessable();
        $this->webhook(['captures' => [['capture_amount' => 49999]]])->assertUnprocessable();
        $this->webhook(['captures' => [['capture_amount' => 50000.5]]])->assertUnprocessable();
        $this->webhook(['captures' => [['unexpected_amount' => 50000]]])->assertUnprocessable();
        $this->webhook(['captures' => [], 'request_amount' => 49999])->assertUnprocessable();
        $this->tx->update(['xendit_payment_request_id' => null]);
        $this->webhook(['payment_request_id' => null])->assertUnprocessable();
        $this->assertSame('pending', $this->tx->fresh()->status);
    }

    public function test_unknown_and_non_capture_events_are_acknowledged(): void
    {
        $this->webhook(event: 'payment.failure')->assertOk()->assertJson(['status' => 'ignored']);
        $this->webhook(event: 'payment.authorization')->assertOk()->assertJson(['status' => 'ignored']);
        $this->webhook(['status' => 'AUTHORIZED'])->assertOk()->assertJson(['status' => 'ignored']);
        $this->webhook(['reference_id' => 'OTHER-1'])->assertOk()->assertJson(['status' => 'ignored']);
        $this->webhook(['reference_id' => 'INV-MISSING'])->assertOk()->assertJson(['status' => 'not found']);
        $this->assertSame('pending', $this->tx->fresh()->status);
    }

    public function test_joki_capture_without_captures_uses_request_amount_and_queues_order_once(): void
    {
        $service = DB::table('list_jokis')->insertGetId(['game_id' => $this->gameId, 'judul' => 'Joki Test', 'harga' => 75000]);
        $order = JokiOrder::create([
            'user_id' => $this->tx->user_id, 'list_joki_id' => $service, 'service_snapshot' => ['judul' => 'Joki Test'],
            'order_number' => 'JOKI-TEST', 'game_user_id' => 'player', 'amount' => 75000, 'payment_channel' => 'BCA_VIRTUAL_ACCOUNT',
            'xendit_payment_request_id' => 'pr-joki', 'status' => 'waiting_payment', 'payment_status' => 'pending',
        ]);
        $data = [
            'reference_id' => $order->order_number, 'payment_request_id' => 'pr-joki', 'captures' => [],
            'request_amount' => 75000, 'channel_code' => 'BCA_VIRTUAL_ACCOUNT',
        ];
        $this->webhook($data)->assertOk()->assertJson(['status' => 'paid']);
        $this->webhook($data)->assertOk()->assertJson(['status' => 'already_paid']);
        $order->refresh();
        $this->assertSame('queued', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(75000, $order->paid_amount);
        $this->assertSame(1, $order->events()->where('type', 'payment')->count());
        $this->assertSame('pending', $this->tx->fresh()->status);
    }

    public function test_verified_payment_cancels_other_buyers_payment_request_once(): void
    {
        $other = Transaction::create([
            'akun_game_id' => $this->tx->akun_game_id, 'user_id' => User::factory()->create()->id, 'transaction_id' => 'INV-OTHER',
            'amount' => 50000, 'status' => 'pending', 'xendit_payment_request_id' => 'pr-other', 'payment_channel' => 'QRIS',
        ]);
        $this->webhook()->assertOk()->assertJson(['status' => 'paid']);
        $this->webhook()->assertOk()->assertJson(['status' => 'already_paid']);
        $this->assertSame('expired', $other->fresh()->status);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->url() === 'https://api.xendit.co/v3/payment_requests/pr-other/cancel');
        Http::assertSentCount(1);
    }

    public function test_invoice_webhook_cannot_settle_direct_payment(): void
    {
        $this->postJson(route('xendit.webhook'), [
            'external_id' => $this->tx->transaction_id, 'status' => 'PAID', 'amount' => 50000,
        ], ['x-callback-token' => 'token-test'])->assertOk()->assertJson(['status' => 'ignored']);
        $this->assertSame('pending', $this->tx->fresh()->status);
    }
}
