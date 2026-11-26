<?php

namespace Tests\Feature\Security;

use App\Models\DitusiProduct;
use App\Models\DitusiTransaction;
use App\Models\User;
use App\Services\DitusiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Phase 0 — TOP-00 / TOP-01: top-up tampil tetapi tidak bisa dipakai, tanpa panggilan jaringan.
 */
class TopupDisabledTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'topup.enabled' => false,
            'ditusi.client_id' => null,
            'ditusi.client_key' => null,
            'ditusi.webhook_token' => null,
        ]);
        Http::fake();
    }

    private function product(): DitusiProduct
    {
        return DitusiProduct::create([
            'product_code' => 'TEST-1', 'game_name' => 'Game', 'game_code' => 'G1',
            'name' => 'Paket 1', 'price' => 10000, 'status' => 'available',
        ]);
    }

    public function test_topup_pages_remain_visible_with_disabled_button(): void
    {
        $this->product();

        $this->get('/topup')->assertOk();
        $this->get('/topup/checkout/TEST-1')->assertOk()->assertSee('Belum tersedia');

        Http::assertNothingSent();
    }

    public function test_order_is_blocked_and_nothing_created(): void
    {
        $this->product();
        $user = User::factory()->create();

        $this->actingAs($user)->post('/topup/order', ['product_code' => 'TEST-1', 'user_id' => '123'])
            ->assertRedirect(route('topup'));

        $this->assertSame(0, DitusiTransaction::count());
        Http::assertNothingSent();
    }

    public function test_ditusi_webhooks_return_503_when_disabled(): void
    {
        $payload = ['data' => ['productCode' => 'NEW-1', 'price' => 1, 'productName' => 'X']];

        $this->postJson('/api/ditusi/callback/product', $payload)->assertStatus(503);
        $this->postJson('/api/ditusi/callback/transaction', ['data' => ['transactionReferenceId' => 'R1']])->assertStatus(503);

        $this->assertSame(0, DitusiProduct::count());
    }

    public function test_ditusi_webhook_fails_closed_without_token_even_when_enabled(): void
    {
        config(['topup.enabled' => true]);

        $this->postJson('/api/ditusi/callback/product', ['data' => ['productCode' => 'NEW-1', 'price' => 1]], ['Authorization' => 'apa-saja'])
            ->assertStatus(401);

        $this->assertSame(0, DitusiProduct::count());
    }

    public function test_sync_commands_refuse_to_run(): void
    {
        $this->artisan('ditusi:sync-games')->assertFailed();
        $this->artisan('ditusi:sync-products')->assertFailed();

        Http::assertNothingSent();
    }

    public function test_ditusi_service_boots_with_empty_config(): void
    {
        $this->assertInstanceOf(DitusiService::class, app(DitusiService::class));
    }
}
