<?php

namespace Tests\Feature\Payment;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;
use Xendit\Invoice\InvoiceApi;

/**
 * Phase 1 — PAY-01..05, ACC-02/03: alur pembayaran jual akun dengan Xendit di-mock.
 */
class AccountPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-test';
    private const SECRET = 'RAHASIA-PASSWORD-AKUN';

    private int $akunId;
    private $xendit;

    protected function setUp(): void
    {
        parent::setUp();
        config(['xendit.webhook_verification_token' => self::TOKEN, 'xendit.secret_key' => 'xnd_development_dummy']);

        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'Game', 'code' => 'G1', 'created_at' => now(), 'updated_at' => now()]);
        $this->akunId = DB::table('akun_game')->insertGetId([
            'game_id' => $gameId, 'judul' => 'Akun Sultan', 'harga_jual' => 50000, 'status' => 'ready',
            'email' => Crypt::encryptString('akun@game.test'), 'password' => Crypt::encryptString(self::SECRET),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->xendit = Mockery::mock(InvoiceApi::class);
        $this->app->instance(InvoiceApi::class, $this->xendit);
    }

    private function akunStatus(): string
    {
        return DB::table('akun_game')->where('id', $this->akunId)->value('status');
    }

    private function pendingTx(User $user, string $ref, string $invoiceId, string $status = 'pending'): Transaction
    {
        return Transaction::create([
            'akun_game_id' => $this->akunId, 'user_id' => $user->id, 'transaction_id' => $ref,
            'xendit_invoice_id' => $invoiceId, 'amount' => 50000, 'currency' => 'IDR',
            'status' => $status, 'expired_at' => now()->addMinutes(10),
        ]);
    }

    private function webhook(array $overrides = [])
    {
        $payload = array_merge([
            'id' => 'inv_A', 'external_id' => 'INV-A', 'status' => 'PAID',
            'amount' => 50000, 'paid_amount' => 50000, 'currency' => 'IDR',
            'payment_channel' => 'BCA', 'paid_at' => '2026-11-26T10:00:00.000Z',
        ], $overrides);

        return $this->postJson('/api/xendit-webhook', $payload, ['x-callback-token' => self::TOKEN]);
    }

    public function test_xendit_key_is_read_from_config(): void
    {
        // Pakai binding asli dari AppServiceProvider (bukan mock)
        $this->app->forgetInstance(InvoiceApi::class);

        $this->assertInstanceOf(InvoiceApi::class, app(InvoiceApi::class));
        $this->assertSame('xnd_development_dummy', \Xendit\Configuration::getDefaultConfiguration()->getApiKey());
    }

    public function test_checkout_creates_invoice_with_snapshot_and_locks_account(): void
    {
        $buyer = User::factory()->create();
        $this->xendit->shouldReceive('createInvoice')->once()
            ->with(Mockery::on(fn ($req) => $req['amount'] == 50000 && $req['currency'] === 'IDR'))
            ->andReturn(['id' => 'inv_new', 'invoice_url' => 'https://checkout-staging.xendit.co/inv_new']);

        $this->actingAs($buyer)->post("/payment/create-invoice/{$this->akunId}")
            ->assertRedirect('https://checkout-staging.xendit.co/inv_new');

        $tx = Transaction::firstOrFail();
        $this->assertSame('inv_new', $tx->xendit_invoice_id);
        $this->assertSame('IDR', $tx->currency);
        $this->assertSame('Akun Sultan', $tx->price_snapshot['judul']);
        $this->assertSame('pending', $this->akunStatus());
    }

    public function test_valid_webhook_marks_paid_and_records_payment_data(): void
    {
        $tx = $this->pendingTx(User::factory()->create(), 'INV-A', 'inv_A');

        $this->webhook()->assertOk()->assertJson(['status' => 'paid']);

        $tx->refresh();
        $this->assertSame('paid', $tx->status);
        $this->assertSame(50000, $tx->paid_amount);
        $this->assertSame('BCA', $tx->payment_method);
        $this->assertSame('sold', $this->akunStatus());
    }

    public function test_replayed_webhook_is_idempotent(): void
    {
        $tx = $this->pendingTx(User::factory()->create(), 'INV-A', 'inv_A');

        $this->webhook()->assertJson(['status' => 'paid']);
        $paidAt = $tx->fresh()->paid_at;
        $this->webhook()->assertJson(['status' => 'already_paid']);

        $this->assertEquals($paidAt, $tx->fresh()->paid_at);
        $this->assertSame(1, Transaction::where('status', 'paid')->count());
    }

    public function test_amount_currency_or_invoice_mismatch_is_rejected(): void
    {
        $tx = $this->pendingTx(User::factory()->create(), 'INV-A', 'inv_A');

        $this->webhook(['amount' => 1000, 'paid_amount' => 1000])->assertStatus(422);
        $this->webhook(['paid_amount' => 40000])->assertStatus(422);
        $this->webhook(['currency' => 'USD'])->assertStatus(422);
        $this->webhook(['id' => 'inv_LAIN'])->assertStatus(422);

        $this->assertSame('pending', $tx->fresh()->status);
        $this->assertSame('ready', $this->akunStatus());
    }

    public function test_unknown_prefix_is_ignored(): void
    {
        $this->webhook(['external_id' => 'TOPUP-123'])->assertOk()->assertJson(['status' => 'ignored']);
        // Phase 3: JOKI- ditangani dispatcher joki; order tak dikenal tidak mengubah apa pun
        $this->webhook(['external_id' => 'JOKI-123'])->assertOk()->assertJson(['status' => 'not found']);
    }

    public function test_paying_voids_other_pending_invoices_for_same_account(): void
    {
        $this->pendingTx(User::factory()->create(), 'INV-A', 'inv_A');
        $other = $this->pendingTx(User::factory()->create(), 'INV-B', 'inv_B');

        $this->xendit->shouldReceive('expireInvoice')->once()->with('inv_B');

        $this->webhook()->assertJson(['status' => 'paid']);
        $this->assertSame('expired', $other->fresh()->status);
    }

    public function test_late_payment_after_account_sold_enters_refund_without_credentials(): void
    {
        $winner = User::factory()->create();
        $late = User::factory()->create();
        $this->pendingTx($winner, 'INV-B', 'inv_B', 'paid');
        DB::table('akun_game')->where('id', $this->akunId)->update(['status' => 'sold']);
        $lateTx = $this->pendingTx($late, 'INV-A', 'inv_A', 'expired');

        $this->webhook()->assertOk()->assertJson(['status' => 'exception']);

        $this->assertSame('refund_pending', $lateTx->fresh()->status);
        $this->assertSame('exception', $lateTx->fresh()->status_before_refund);
        $this->assertSame(1, Transaction::where('status', 'paid')->count());

        // Pembeli terlambat tidak melihat kredensial
        $this->actingAs($late)->get("/payment/success/{$lateTx->id}")->assertOk()->assertDontSee(self::SECRET);
    }

    public function test_late_payment_on_still_available_account_is_honored(): void
    {
        $tx = $this->pendingTx(User::factory()->create(), 'INV-A', 'inv_A', 'expired');

        $this->webhook()->assertJson(['status' => 'paid']);

        $this->assertSame('paid', $tx->fresh()->status);
        $this->assertSame('sold', $this->akunStatus());
    }

    public function test_buyer_sees_credentials_only_after_paid_and_others_cannot(): void
    {
        $buyer = User::factory()->create();
        $tx = $this->pendingTx($buyer, 'INV-A', 'inv_A');
        $this->xendit->shouldReceive('getInvoiceById')->andReturn($this->invoice('PENDING', 50000));

        $this->actingAs($buyer)->get("/payment/success/{$tx->id}")->assertOk()->assertDontSee(self::SECRET);

        $this->webhook();
        $this->actingAs($buyer)->get("/payment/success/{$tx->id}")->assertOk()->assertSee(self::SECRET);
        $this->actingAs(User::factory()->create())->get("/payment/success/{$tx->id}")->assertForbidden();
    }

    public function test_success_page_verifies_with_xendit_and_checks_amount(): void
    {
        $buyer = User::factory()->create();
        $tx = $this->pendingTx($buyer, 'INV-A', 'inv_A');

        $this->xendit->shouldReceive('getInvoiceById')->with('inv_A')->andReturn($this->invoice('PAID', 1000), $this->invoice('PAID', 50000));

        $this->actingAs($buyer)->get("/payment/success/{$tx->id}")->assertOk();
        $this->assertSame('pending', $tx->fresh()->status, 'Nominal tidak cocok tidak boleh menandai lunas');

        $this->actingAs($buyer)->get("/payment/success/{$tx->id}")->assertOk();
        $this->assertSame('paid', $tx->fresh()->status);
    }

    public function test_cancel_marks_cancelled_voids_invoice_and_releases_account(): void
    {
        $buyer = User::factory()->create();
        $tx = $this->pendingTx($buyer, 'INV-A', 'inv_A');
        DB::table('akun_game')->where('id', $this->akunId)->update(['status' => 'pending']);
        $this->xendit->shouldReceive('expireInvoice')->once()->with('inv_A');

        $this->actingAs($buyer)->post("/payment/cancel/{$tx->id}")->assertRedirect(route('payment.history'));

        $this->assertSame('cancelled', $tx->fresh()->status);
        $this->assertSame('ready', $this->akunStatus());
        $this->actingAs($buyer)->get('/payment/history')->assertOk();
    }

    public function test_non_payable_status_is_not_changed_by_payment(): void
    {
        $tx = $this->pendingTx(User::factory()->create(), 'INV-A', 'inv_A', 'refunded');

        $this->webhook()->assertJson(['status' => 'ignored']);
        $this->assertSame('refunded', $tx->fresh()->status);
    }

    // AI-01: judul detail pesanan mengikuti status sebenarnya
    public function test_order_detail_heading_matches_status(): void
    {
        $buyer = User::factory()->create();

        $refunded = $this->pendingTx($buyer, 'INV-RF', 'inv_RF', 'refunded');
        $this->actingAs($buyer)->get("/payment/success/{$refunded->id}")->assertOk()
            ->assertSee('Dana sudah dikembalikan')->assertDontSee('Pembayaran Belum Diterima')->assertDontSee(self::SECRET);

        $expired = $this->pendingTx($buyer, 'INV-EX', 'inv_EX', 'expired');
        $this->actingAs($buyer)->get("/payment/success/{$expired->id}")->assertOk()
            ->assertSee('Waktu pembayaran habis')->assertDontSee(self::SECRET);

        $pending = $this->pendingTx($buyer, 'INV-PD', 'inv_PD');
        $this->xendit->shouldReceive('getInvoiceById')->andReturn($this->invoice('PENDING', 50000));
        $this->actingAs($buyer)->get("/payment/success/{$pending->id}")->assertOk()
            ->assertSee('Menunggu pembayaran')->assertSee('Batalkan Tagihan')
            ->assertDontSee('dikirimkan ke Email', false);
    }

    private function invoice(string $status, int $amount)
    {
        $invoice = Mockery::mock();
        $invoice->shouldReceive('getStatus')->andReturn($status);
        $invoice->shouldReceive('getAmount')->andReturn((float) $amount);
        $invoice->shouldReceive('getCurrency')->andReturn('IDR');
        $invoice->shouldReceive('getPaymentMethod')->andReturn('BANK_TRANSFER');

        return $invoice;
    }
}
