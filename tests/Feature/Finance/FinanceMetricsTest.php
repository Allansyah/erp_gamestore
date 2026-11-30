<?php

namespace Tests\Feature\Finance;

use App\Models\JokiOrder;
use App\Models\RefundRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Csv;
use App\Support\Finance\AccountCostBackfill;
use App\Support\Finance\FinanceMetrics;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FinanceMetricsTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private int $game;
    private FinanceMetrics $metrics;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-30 12:00:00', 'Asia/Jakarta'));
        $this->buyer = User::factory()->create();
        $this->game = DB::table('kategori_game')->insertGetId(['name' => 'Game', 'code' => 'FIN']);
        $this->metrics = app(FinanceMetrics::class);
    }

    public function test_gross_and_refund_are_recognized_in_their_own_months(): void
    {
        $this->accountPayment([
            'status' => 'refunded', 'amount' => 120000, 'paid_amount' => 100000,
            'paid_at' => '2026-10-31 23:59:59', 'refund_amount' => 80000, 'refunded_at' => '2026-11-01 00:00:00',
        ]);
        $this->accountPayment(['status' => 'exception', 'paid_at' => '2026-10-10 10:00:00', 'amount' => 25000]);
        $this->accountPayment(['status' => 'refund_pending', 'paid_at' => '2026-10-11 10:00:00', 'amount' => 5000]);
        $this->accountPayment(['status' => 'pending', 'paid_at' => '2026-10-10 10:00:00', 'amount' => 999999]);
        $this->jokiPayment([
            'payment_status' => 'refunded', 'paid_at' => '2026-10-15 10:00:00',
            'amount' => 40000, 'paid_amount' => null, 'refund_amount' => 10000, 'refunded_at' => '2026-11-03 10:00:00',
        ]);

        $october = $this->metrics->summary(Carbon::parse('2026-10-01'), Carbon::parse('2026-10-31'));
        $november = $this->metrics->summary(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));

        $this->assertSame([130000, 0, 130000], $this->money($october['lines']['akun']));
        $this->assertSame([40000, 0, 40000], $this->money($october['lines']['joki']));
        $this->assertSame([0, 80000, -80000], $this->money($november['lines']['akun']));
        $this->assertSame([0, 10000, -10000], $this->money($november['lines']['joki']));
        $this->assertSame(['count' => 1, 'sum' => 999999], $october['pending']['akun']);
    }

    public function test_finance_cards_and_report_share_payment_date_and_amount_for_both_lines(): void
    {
        $this->accountPayment([
            'status' => 'refunded', 'paid_amount' => 123456, 'amount' => 120000,
            'paid_at' => '2026-10-15 12:00:00', 'created_at' => '2026-09-30 12:00:00', 'refunded_at' => now(),
        ]);
        $this->accountPayment([
            'paid_at' => '2026-11-01 12:00:00', 'created_at' => '2026-10-15 12:00:00', 'amount' => 900000,
        ]);
        $this->jokiPayment(['payment_status' => 'refund_pending', 'paid_at' => '2026-10-15 13:00:00', 'paid_amount' => 76543]);
        $this->actingAs($this->admin());

        $index = $this->get('/finance?date_from=2026-10-01&date_to=2026-10-31')
            ->assertOk()->assertSee('Rp 123.456')->assertSee('Rp 76.543')->assertViewHas('totalTransactions', 1);
        $report = $this->get('/finance/report?from=2026-10-01&to=2026-10-31')
            ->assertOk()->assertSee('Rp 123.456')->assertSee('Rp 76.543')->viewData('report');

        $this->assertSame($report['lines']['akun']['gross'], $index->viewData('totalRevenue'));
        $this->assertSame($report['lines']['joki']['gross'], $index->viewData('joki')['revenue']);
    }

    public function test_sale_snapshots_cost_and_retries_do_not_reprice_margin(): void
    {
        Notification::fake();
        $transaction = $this->accountPayment(['status' => 'pending', 'paid_at' => null], hargaBeli: 42000);

        $this->assertNull($transaction->cost_at_sale);
        $this->assertSame('paid', $transaction->markPaid(['paid_amount' => 95000]));
        $this->assertSame(42000, $transaction->cost_at_sale);
        $this->assertFalse($transaction->cost_is_estimate);
        $this->assertSame('sold', $transaction->akunGame->status);

        $transaction->akunGame->update(['harga_beli' => 80000]);
        $this->assertSame('already_paid', $transaction->markPaid(['paid_amount' => 95000]));
        $this->assertSame(42000, $transaction->cost_at_sale);
        $line = $this->metrics->summary(now(), now())['lines']['akun'];
        $this->assertSame(42000, $line['cost']);
        $this->assertSame(53000, $line['margin']);
        $this->assertSame(0, $line['cost_estimated_count']);
    }

    public function test_backfill_only_marks_missing_historical_costs_as_estimates(): void
    {
        $historical = collect(['paid', 'refunded', 'refund_pending', 'exception'])->map(
            fn (string $status) => $this->accountPayment(['status' => $status], hargaBeli: 35000)
        );
        $zero = $this->accountPayment([], hargaBeli: 10000);
        $zero->forceFill(['cost_at_sale' => 0])->save();
        $pending = $this->accountPayment(['status' => 'pending']);

        $this->assertSame(4, AccountCostBackfill::run());
        foreach ($historical as $transaction) {
            $transaction->refresh();
            $this->assertSame(35000, $transaction->cost_at_sale);
            $this->assertTrue($transaction->cost_is_estimate);
            $transaction->akunGame->update(['harga_beli' => 50000]);
        }

        $this->assertSame(0, AccountCostBackfill::run());
        $this->assertSame(35000, $historical->first()->fresh()->cost_at_sale);
        $this->assertSame(0, $zero->fresh()->cost_at_sale);
        $this->assertFalse($zero->fresh()->cost_is_estimate);
        $this->assertNull($pending->fresh()->cost_at_sale);
        $this->assertFalse($pending->fresh()->cost_is_estimate);

        $line = $this->metrics->summary(now(), now())['lines']['akun'];
        $this->assertSame(35000, $line['cost']);
        $this->assertSame(1, $line['cost_estimated_count']);
    }

    public function test_negative_legacy_cost_does_not_prevent_payment_or_backfill(): void
    {
        Notification::fake();
        $transaction = $this->accountPayment(['status' => 'pending', 'paid_at' => null], hargaBeli: -1000);

        $this->assertSame('paid', $transaction->markPaid());
        $this->assertNull($transaction->cost_at_sale);
        $this->assertSame(0, AccountCostBackfill::run());
        $this->assertFalse($transaction->fresh()->cost_is_estimate);
    }

    public function test_summary_query_budget_and_dashboard_contract_at_wib_day_boundaries(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $today = $this->accountPayment(['paid_amount' => 110000, 'paid_at' => '2026-11-30 23:59:59']);
        $today->forceFill(['cost_at_sale' => 40000])->save();
        $this->accountPayment(['paid_amount' => 20000, 'paid_at' => '2026-11-29 23:59:59']);
        $this->accountPayment(['paid_amount' => 900000, 'paid_at' => '2026-12-01 00:00:00']);
        $this->jokiPayment([
            'status' => 'cancelled', 'payment_status' => 'refunded', 'paid_amount' => 30000,
            'paid_at' => '2026-11-30 00:00:00', 'refund_amount' => 5000, 'refunded_at' => '2026-11-30 11:00:00',
        ]);
        $this->jokiPayment(['paid_amount' => 10000, 'paid_at' => '2026-10-01 00:00:00']);
        $this->refund(['status' => 'requested', 'created_at' => now()->subHours(25)]);
        $today->akunGame->update(['quarantined_at' => now()]);
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(), 'connection' => 'sync', 'queue' => 'default', 'payload' => '{}', 'exception' => '',
        ]);

        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $report = $this->metrics->summary(Carbon::parse('2026-10-01'), Carbon::parse('2026-10-31'));
            $this->assertLessThanOrEqual(8, count(DB::getQueryLog()));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $this->assertSame(10000, $report['lines']['joki']['gross']);
        $this->assertNull($report['lines']['joki']['cost']);
        $this->assertNull($report['lines']['joki']['margin']);
        $this->assertTrue($report['lines']['joki']['joki_wage_note']);
        $this->assertSame('Gaji penjoki dibayar owner di luar sistem', $report['lines']['joki']['wage_note']);
        $this->assertSame([
            'date' => '2026-11-30', 'paid_count' => 2, 'gross' => 140000, 'refund' => 5000,
            'actions' => ['refund_overdue' => 1, 'refund_open' => 1, 'joki_unassigned' => 1, 'failed_jobs' => 1, 'quarantined_accounts' => 1],
        ], $report['daily']);
        $this->assertSame($report['daily'], $this->metrics->daily(Carbon::parse('2026-11-29 17:00:00', 'UTC')));
        $this->assertSame(900000, $this->metrics->daily(Carbon::parse('2026-12-01'))['gross']);

        $this->assertSame(['2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11'], array_column($report['monthly'], 'month'));
        $this->assertSame(
            ['month' => '2026-06', 'label' => 'Jun 2026', 'gross' => 0, 'refund' => 0, 'cost' => 0, 'margin' => 0],
            $report['monthly'][0],
        );
        $this->assertSame(
            ['month' => '2026-11', 'label' => 'Nov 2026', 'gross' => 160000, 'refund' => 5000, 'cost' => 40000, 'margin' => 115000],
            $report['monthly'][5],
        );
        $this->assertSame(array_slice($report['monthly'], -2), $this->metrics->monthly(2));
    }

    public function test_sql_overdue_matches_refund_deadlines_with_bank_and_review_in_either_order(): void
    {
        config(['store.refund_review_hours' => 12, 'store.refund_transfer_hours' => 36]);
        $bank = ['bank_name' => 'BCA', 'account_holder' => 'Pembeli', 'account_number' => '123456'];
        $refunds = collect([
            $this->refund(['status' => 'requested', 'created_at' => now()->subHours(13)]),
            $this->refund(['status' => 'requested', 'created_at' => now()->subHours(12)]),
            $this->refund(['status' => 'approved', 'reviewed_at' => now()->subDays(4)]),
            $this->refund(['status' => 'approved', 'reviewed_at' => now()->subHours(38), 'bank_completed_at' => now()->subHours(37)] + $bank),
            $this->refund(['status' => 'approved', 'reviewed_at' => now()->subHours(35), 'bank_completed_at' => now()->subDays(3)] + $bank),
            $this->refund(['status' => 'approved', 'reviewed_at' => now()->subDays(3), 'bank_completed_at' => now()->subHours(35)] + $bank),
            $this->refund(['status' => 'approved', 'updated_at' => now()->subHours(37)] + $bank),
            $this->refund(['status' => 'approved', 'bank_name' => " \t", 'updated_at' => now()->subDays(3)] + $bank),
        ]);
        $overdue = $refunds->filter->isOverdue()->count();
        $this->assertSame(3, $overdue);

        $report = $this->metrics->summary(now(), now());
        $this->assertSame($overdue, $report['kpi']['refund_overdue']);
        $this->assertSame($overdue, $report['daily']['actions']['refund_overdue']);
        $this->assertSame(8, $report['daily']['actions']['refund_open']);
        $this->assertSame(8000, $report['pending']['refund_open']);
    }

    public function test_transaction_csv_streams_safe_cells_with_the_same_filters_as_the_table(): void
    {
        $formula = '=HYPERLINK("https://example.test","click")';
        $this->buyer->update(['name' => $formula]);
        $common = ['payment_method' => 'QRIS', 'created_at' => '2026-11-29 00:00:00'];
        $first = $this->accountPayment(['transaction_id' => 'CSV-1'] + $common);
        $second = $this->accountPayment(['transaction_id' => 'CSV-2', 'created_at' => '2026-11-29 23:59:59'] + $common);
        $this->accountPayment(['transaction_id' => 'CSV-out', 'created_at' => '2026-11-30 00:00:00'] + $common);
        $this->accountPayment(['transaction_id' => 'CSV-pending', 'status' => 'pending'] + $common);

        $this->actingAs($this->admin());
        $filters = 'date_from=2026-11-29&date_to=2026-11-29&status=paid&payment_method=QRIS&search_query=CSV';
        $table = $this->getJson('/finance?draw=1&start=0&length=10&' . $filters, ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonCount(2, 'data');
        $this->assertEqualsCanonicalizing([$first->transaction_id, $second->transaction_id], array_column($table->json('data'), 'transaction_id'));

        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $response = $this->get('/finance/export?' . $filters)->assertOk();
            $this->assertFalse(collect(DB::getQueryLog())->contains(fn (array $query) => str_contains($query['query'], 'from `transactions`')));
            DB::flushQueryLog();

            $content = $response->streamedContent();
            $this->assertTrue(collect(DB::getQueryLog())->contains(fn (array $query) => str_contains($query['query'], 'from `transactions`')));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $rows = $this->csvRows($content);
        $this->assertSame(['CSV-2', 'CSV-1'], array_column($rows, 1));
        $this->assertSame(["'" . $formula, "'" . $formula], array_column($rows, 2));
        $this->assertSame(['100000', '100000'], array_column($rows, 6));

        foreach (['=formula', '+formula', '-formula', '@formula', "\tformula", "\rformula"] as $unsafe) {
            $this->assertSame("'" . $unsafe, Csv::safe($unsafe));
        }
        $this->assertSame(-42, Csv::safe(-42));
        $this->assertSame('123', Csv::safe('123'));
    }

    public function test_ledger_streams_the_four_flows_in_timestamp_order_and_escapes_formulas(): void
    {
        $this->accountPayment([
            'transaction_id' => '=ACCOUNT', 'status' => 'refunded', 'paid_at' => '2026-11-30 10:00:05',
            'paid_amount' => 80000, 'refunded_at' => '2026-11-30 10:01:00', 'refund_amount' => 50000, 'refund_reference' => '+transfer',
        ]);
        $this->jokiPayment([
            'order_number' => 'J-1', 'payment_status' => 'refunded', 'paid_at' => '2026-11-30 10:00:01',
            'amount' => 30000, 'refunded_at' => '2026-11-30 10:00:06', 'refund_amount' => 30000, 'refund_reference' => '@transfer',
        ]);
        $this->accountPayment(['transaction_id' => 'NEXT-DAY', 'paid_at' => '2026-12-01 00:00:00']);

        $response = $this->actingAs($this->admin())->get('/finance/report/export?from=2026-11-30&to=2026-11-30')->assertOk();
        $rows = $this->csvRows($response->streamedContent());

        $this->assertSame(['J-1', "'=ACCOUNT", 'J-1', "'=ACCOUNT"], array_column($rows, 3));
        $this->assertSame(['Pembayaran', 'Pembayaran', 'Refund', 'Refund'], array_column($rows, 2));
        $this->assertSame(['30000', '80000', '0', '0'], array_column($rows, 6));
        $this->assertSame(['0', '0', '30000', '50000'], array_column($rows, 7));
        $this->assertSame(['', '', "'@transfer", "'+transfer"], array_column($rows, 8));
    }

    private function accountPayment(array $attributes = [], int $hargaBeli = 70000): Transaction
    {
        $account = DB::table('akun_game')->insertGetId([
            'game_id' => $this->game, 'judul' => 'Akun', 'status' => 'ready', 'harga_beli' => $hargaBeli,
        ]);

        $transaction = new Transaction($attributes + [
            'akun_game_id' => $account, 'user_id' => $this->buyer->id, 'transaction_id' => 'TX-' . Str::ulid(),
            'status' => 'paid', 'amount' => 100000, 'paid_at' => now(),
        ]);
        $transaction->forceFill(array_intersect_key($attributes, array_flip(['created_at', 'updated_at'])))->save();

        return $transaction;
    }

    private function jokiPayment(array $attributes = []): JokiOrder
    {
        $service = DB::table('list_jokis')->insertGetId([
            'game_id' => $this->game, 'judul' => 'Jasa', 'harga' => 15000, 'status' => 'ready', 'is_active' => true,
        ]);

        return JokiOrder::create($attributes + [
            'list_joki_id' => $service, 'user_id' => $this->buyer->id, 'order_number' => 'JK-' . Str::ulid(),
            'service_snapshot' => ['judul' => 'Jasa'], 'game_user_id' => 'fixture',
            'status' => 'queued', 'payment_status' => 'paid', 'amount' => 15000, 'paid_at' => now(),
        ]);
    }

    private function refund(array $attributes): RefundRequest
    {
        $refund = new RefundRequest($attributes + [
            'user_id' => $this->buyer->id, 'refundable_type' => Transaction::class, 'refundable_id' => $this->accountPayment(['status' => 'pending', 'paid_at' => null])->id,
            'amount' => 1000, 'initiated_by' => 'customer',
        ]);
        $refund->forceFill(array_intersect_key($attributes, array_flip(['created_at', 'updated_at'])))->save();

        return $refund;
    }

    private function admin(): User
    {
        Role::findOrCreate('Superuser', 'web');
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('Administrator', 'web'));
        $admin->givePermissionTo(Permission::findOrCreate('read finance', 'web'), Permission::findOrCreate('read finance/report', 'web'));

        return $admin;
    }

    private function money(array $line): array
    {
        return [$line['gross'], $line['refund'], $line['net']];
    }

    private function csvRows(string $content): array
    {
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, $content);
        rewind($stream);
        fgetcsv($stream, escape: '');

        $rows = [];
        while (($row = fgetcsv($stream, escape: '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }
}
