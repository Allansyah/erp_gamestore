<?php

namespace Tests\Feature\Payment;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Phase 0 — SEC-05 (versi minimal): webhook Xendit fail closed.
 * Validasi nominal/currency/invoice dikerjakan di Phase 1 (PAY-03).
 */
class WebhookSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Transaction $transaction;

    protected function setUp(): void
    {
        parent::setUp();

        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'Game', 'code' => 'G1', 'created_at' => now(), 'updated_at' => now()]);
        $akunId = DB::table('akun_game')->insertGetId([
            'game_id' => $gameId, 'judul' => 'Akun Test', 'harga_jual' => 50000,
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->transaction = Transaction::create([
            'akun_game_id' => $akunId,
            'user_id' => User::factory()->create()->id,
            'transaction_id' => 'INV-TEST-1',
            'amount' => 50000,
            'status' => 'pending',
            'expired_at' => now()->addMinutes(10),
        ]);
    }

    private function paidPayload(): array
    {
        return ['id' => 'inv_123', 'external_id' => 'INV-TEST-1', 'status' => 'PAID', 'amount' => 50000];
    }

    public function test_webhook_rejected_when_token_not_configured(): void
    {
        config(['xendit.webhook_verification_token' => null]);

        $this->postJson('/api/xendit-webhook', $this->paidPayload(), ['x-callback-token' => 'apa-saja'])
            ->assertStatus(503);

        $this->assertSame('pending', $this->transaction->fresh()->status);
    }

    public function test_webhook_rejected_with_wrong_or_missing_token(): void
    {
        config(['xendit.webhook_verification_token' => 'token-benar']);

        $this->postJson('/api/xendit-webhook', $this->paidPayload(), ['x-callback-token' => 'token-salah'])
            ->assertStatus(401);
        $this->postJson('/api/xendit-webhook', $this->paidPayload())
            ->assertStatus(401);

        $this->assertSame('pending', $this->transaction->fresh()->status);
    }

    public function test_webhook_with_valid_token_still_marks_paid(): void
    {
        config(['xendit.webhook_verification_token' => 'token-benar']);

        $this->postJson('/api/xendit-webhook', $this->paidPayload(), ['x-callback-token' => 'token-benar'])
            ->assertOk();

        $this->assertSame('paid', $this->transaction->fresh()->status);
        $this->assertSame('sold', DB::table('akun_game')->where('id', $this->transaction->akun_game_id)->value('status'));
    }
}
