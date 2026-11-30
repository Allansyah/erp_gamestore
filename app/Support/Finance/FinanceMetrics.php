<?php

namespace App\Support\Finance;

use App\Models\ChatMessage;
use App\Models\JokiOrder;
use App\Models\RefundRequest;
use App\Models\Review;
use App\Models\Transaction;
use App\Support\StoreSettings;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class FinanceMetrics
{
    public const PAID_ACCOUNT = ['paid', 'exception', 'refund_pending', 'refunded'];
    public const PAID_JOKI = ['paid', 'refund_pending', 'refunded'];

    private const PAID_AMOUNT = 'COALESCE(paid_amount, amount)';

    public function summary(Carbon $from, Carbon $to): array
    {
        [$from, $until] = $this->bounds($from, $to);
        $today = now()->startOfDay();
        [$accounts, $joki] = $this->salesAggregates($from, $until, $today);
        $refunds = $this->refundAggregates($from, $until);
        $actions = $this->actions($refunds, $joki);
        $reviews = Review::published()->where('created_at', '>=', $from)->where('created_at', '<', $until)
            ->selectRaw('COUNT(*) AS total, AVG(rating) AS average')->first();

        return [
            'lines' => [
                'akun' => $this->line('Pembelian Akun', $accounts) + [
                    'cost' => (int) $accounts->cost,
                    'margin' => (int) $accounts->sold_gross - (int) $accounts->cost,
                    'cost_estimated_count' => (int) $accounts->cost_estimated_count,
                ],
                'joki' => $this->line('Jasa Joki', $joki) + [
                    'cost' => null,
                    'margin' => null,
                    'joki_wage_note' => true,
                    'wage_note' => 'Gaji penjoki dibayar owner di luar sistem',
                ],
            ],
            'pending' => [
                'akun' => ['count' => (int) $accounts->pending_count, 'sum' => (int) $accounts->pending_amount],
                'joki' => ['count' => (int) $joki->pending_count, 'sum' => (int) $joki->pending_amount],
                'refund_open' => (int) $refunds->open_amount,
            ],
            'kpi' => [
                'conversion_akun' => $this->pct($accounts->paid_count, $accounts->created_count),
                'conversion_joki' => $this->pct($joki->paid_count, $joki->created_count),
                'joki_completion' => $this->pct($joki->completed_count, $joki->completed_count + $joki->cancelled_paid_count),
                'refund_rate' => $this->pct($refunds->created_count, $accounts->paid_count + $joki->paid_count),
                'rating_avg' => $reviews->total ? round($reviews->average, 1) : null,
                'rating_count' => (int) $reviews->total,
                'chat_response_minutes' => $this->chatResponseMinutes($from, $until),
                'refund_overdue' => $actions['refund_overdue'],
                'failed_jobs' => $actions['failed_jobs'],
                'joki_unassigned' => $actions['joki_unassigned'],
            ],
            'daily' => $this->dailyTotals($today, $accounts, $joki, $actions),
            'monthly' => $this->monthly(),
        ];
    }

    public function daily(Carbon $day): array
    {
        [$day, $until] = $this->bounds($day, $day);
        [$accounts, $joki] = $this->salesAggregates($day, $until, $day);

        return $this->dailyTotals($day, $accounts, $joki, $this->actions($this->refundAggregates($day, $until), $joki));
    }

    public function monthly(int $months = 6): array
    {
        if ($months < 1) {
            return [];
        }

        $current = now()->startOfMonth();
        $first = $current->copy()->subMonths($months - 1);
        $totals = DB::query()->fromSub($this->movements($first, $current->copy()->addMonth()), 'movements')
            ->selectRaw("DATE_FORMAT(happened_at, '%Y-%m') AS month")
            ->selectRaw('SUM(gross) AS gross, SUM(refund) AS refund, SUM(cost) AS cost')
            ->groupBy('month')->get()->keyBy('month');

        $result = [];
        for ($month = $first->copy(); $month <= $current; $month->addMonth()) {
            $key = $month->format('Y-m');
            $row = $totals->get($key);
            $gross = (int) ($row->gross ?? 0);
            $refund = (int) ($row->refund ?? 0);
            $cost = (int) ($row->cost ?? 0);
            $result[] = [
                'month' => $key, 'label' => $month->format('M Y'),
                'gross' => $gross, 'refund' => $refund, 'cost' => $cost, 'margin' => $gross - $refund - $cost,
            ];
        }

        return $result;
    }

    public function overview(Carbon $from, Carbon $to): array
    {
        [$from, $until] = $this->bounds($from, $to);
        [$accounts, $joki] = $this->salesAggregates($from, $until, now()->startOfDay());

        return [
            'akun' => $this->line('Pembelian Akun', $accounts) + ['today_gross' => (int) $accounts->day_gross],
            'joki' => $this->line('Jasa Joki', $joki) + ['refund_pending' => (int) $joki->refund_pending_count],
        ];
    }

    public function ledger(Carbon $from, Carbon $to): Builder
    {
        [$from, $until] = $this->bounds($from, $to);

        return DB::query()->fromSub($this->movements($from, $until), 'movements')
            ->leftJoin('users', 'users.id', '=', 'movements.user_id')
            ->select('movements.*', 'users.email')
            ->orderBy('happened_at')->orderBy('stream')->orderBy('source_id');
    }

    private function bounds(Carbon $from, Carbon $to): array
    {
        $timezone = config('app.timezone');

        return [
            $from->copy()->setTimezone($timezone)->startOfDay(),
            $to->copy()->setTimezone($timezone)->startOfDay()->addDay(),
        ];
    }

    private function salesAggregates(Carbon $from, Carbon $until, Carbon $day): array
    {
        $accounts = $this->paymentAggregates(DB::table('transactions'), 'status', self::PAID_ACCOUNT, $from, $until, $day)
            ->selectRaw("SUM(CASE WHEN status = 'paid' AND paid_at >= ? AND paid_at < ? THEN cost_at_sale END) AS cost", [$from, $until])
            ->selectRaw("SUM(CASE WHEN status = 'paid' AND paid_at >= ? AND paid_at < ? THEN " . self::PAID_AMOUNT . ' END) AS sold_gross', [$from, $until])
            ->selectRaw("COUNT(CASE WHEN status = 'paid' AND paid_at >= ? AND paid_at < ? AND cost_is_estimate THEN 1 END) AS cost_estimated_count", [$from, $until])
            ->first();

        $joki = $this->paymentAggregates(DB::table('joki_orders'), 'payment_status', self::PAID_JOKI, $from, $until, $day)
            ->selectRaw("COUNT(CASE WHEN status = 'completed' AND completed_at >= ? AND completed_at < ? THEN 1 END) AS completed_count", [$from, $until])
            ->selectRaw("COUNT(CASE WHEN status = 'cancelled' AND payment_status IN ('refund_pending', 'refunded') AND cancelled_at >= ? AND cancelled_at < ? THEN 1 END) AS cancelled_paid_count", [$from, $until])
            ->selectRaw("COUNT(CASE WHEN status = 'queued' AND assigned_user_id IS NULL THEN 1 END) AS unassigned_count")
            ->selectRaw("COUNT(CASE WHEN payment_status = 'refund_pending' THEN 1 END) AS refund_pending_count")
            ->first();

        return [$accounts, $joki];
    }

    private function paymentAggregates(Builder $query, string $status, array $paidStatuses, Carbon $from, Carbon $until, Carbon $day): Builder
    {
        $placeholders = implode(', ', array_fill(0, count($paidStatuses), '?'));
        $paid = "$status IN ($placeholders) AND paid_at >= ? AND paid_at < ?";
        $refund = "$status = 'refunded' AND refunded_at >= ? AND refunded_at < ?";
        $paidAmount = self::PAID_AMOUNT;
        $tomorrow = $day->copy()->addDay();

        return $query
            ->selectRaw('COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) AS created_count', [$from, $until])
            ->selectRaw("COUNT(CASE WHEN $status = 'pending' THEN 1 END) AS pending_count")
            ->selectRaw("SUM(CASE WHEN $status = 'pending' THEN amount END) AS pending_amount")
            ->selectRaw("COUNT(CASE WHEN $paid THEN 1 END) AS paid_count", [...$paidStatuses, $from, $until])
            ->selectRaw("SUM(CASE WHEN $paid THEN $paidAmount END) AS gross", [...$paidStatuses, $from, $until])
            ->selectRaw("SUM(CASE WHEN $refund THEN refund_amount END) AS refund", [$from, $until])
            ->selectRaw("COUNT(CASE WHEN $paid THEN 1 END) AS day_paid_count", [...$paidStatuses, $day, $tomorrow])
            ->selectRaw("SUM(CASE WHEN $paid THEN $paidAmount END) AS day_gross", [...$paidStatuses, $day, $tomorrow])
            ->selectRaw("SUM(CASE WHEN $refund THEN refund_amount END) AS day_refund", [$day, $tomorrow]);
    }

    private function movements(Carbon $from, Carbon $until): Builder
    {
        return $this->movement('transactions', 'status', 'transaction_id', self::PAID_ACCOUNT, 1, $from, $until)
            ->unionAll($this->movement('transactions', 'status', 'transaction_id', [], 2, $from, $until))
            ->unionAll($this->movement('joki_orders', 'payment_status', 'order_number', self::PAID_JOKI, 3, $from, $until))
            ->unionAll($this->movement('joki_orders', 'payment_status', 'order_number', [], 4, $from, $until));
    }

    private function movement(string $table, string $status, string $reference, array $paidStatuses, int $stream, Carbon $from, Carbon $until): Builder
    {
        $payment = $paidStatuses !== [];
        $date = $payment ? 'paid_at' : 'refunded_at';
        $cost = $table === 'transactions' && $payment ? "CASE WHEN status = 'paid' THEN cost_at_sale ELSE 0 END" : '0';

        return DB::table($table)
            ->whereIn($status, $payment ? $paidStatuses : ['refunded'])
            ->where($date, '>=', $from)->where($date, '<', $until)
            ->selectRaw("? AS stream, id AS source_id, user_id, $date AS happened_at, $reference AS reference", [$stream])
            ->selectRaw($payment ? 'payment_method AS method, ' . self::PAID_AMOUNT . ' AS gross, 0 AS refund, NULL AS transfer_reference'
                : 'NULL AS method, 0 AS gross, refund_amount AS refund, refund_reference AS transfer_reference')
            ->selectRaw("$cost AS cost");
    }

    private function refundAggregates(Carbon $from, Carbon $until): object
    {
        $now = now()->format('Y-m-d H:i:s.u');
        $reviewHours = StoreSettings::get('rules.refund_review_hours');
        $transferHours = StoreSettings::get('rules.refund_transfer_hours');
        $open = implode(', ', array_fill(0, count(RefundRequest::OPEN), '?'));

        // Nomor rekening terenkripsi. Jalur penulisan refund memvalidasi isinya sebelum menyimpan.
        return DB::table('refund_requests as r')
            ->leftJoin('transactions as tx', fn ($join) => $join->on('tx.id', '=', 'r.refundable_id')
                ->where('r.refundable_type', (new Transaction)->getMorphClass()))
            ->leftJoin('joki_orders as joki', fn ($join) => $join->on('joki.id', '=', 'r.refundable_id')
                ->where('r.refundable_type', (new JokiOrder)->getMorphClass()))
            ->selectRaw('COUNT(CASE WHEN r.created_at >= ? AND r.created_at < ? THEN 1 END) AS created_count', [$from, $until])
            ->selectRaw("COUNT(CASE WHEN r.status IN ($open) THEN 1 END) AS open_count", RefundRequest::OPEN)
            ->selectRaw("SUM(CASE WHEN r.status IN ($open) THEN r.amount END) AS open_amount", RefundRequest::OPEN)
            ->selectRaw("COUNT(CASE
                WHEN r.status = 'requested' AND TIMESTAMPADD(HOUR, COALESCE(
                    CAST(JSON_UNQUOTE(JSON_EXTRACT(COALESCE(tx.policy_snapshot, joki.policy_snapshot), '$.refund_review_hours')) AS SIGNED), ?
                ), r.created_at) < ? THEN 1
                WHEN r.status = 'approved' AND r.bank_name REGEXP '[^[:space:]]'
                    AND r.account_number IS NOT NULL AND r.account_number <> '' AND r.account_holder REGEXP '[^[:space:]]'
                    AND TIMESTAMPADD(HOUR, COALESCE(
                        CAST(JSON_UNQUOTE(JSON_EXTRACT(COALESCE(tx.policy_snapshot, joki.policy_snapshot), '$.refund_transfer_hours')) AS SIGNED), ?
                    ), COALESCE(GREATEST(r.reviewed_at, r.bank_completed_at), r.reviewed_at, r.bank_completed_at, r.updated_at)) < ? THEN 1
                END) AS overdue", [$reviewHours, $now, $transferHours, $now])
            ->first();
    }

    private function actions(object $refunds, object $joki): array
    {
        $counts = DB::query()
            ->selectSub(DB::table('failed_jobs')->selectRaw('COUNT(*)'), 'failed_jobs')
            ->selectSub(DB::table('akun_game')->whereNotNull('quarantined_at')->selectRaw('COUNT(*)'), 'quarantined_accounts')
            ->first();

        return [
            'refund_overdue' => (int) $refunds->overdue,
            'refund_open' => (int) $refunds->open_count,
            'joki_unassigned' => (int) $joki->unassigned_count,
            'failed_jobs' => (int) $counts->failed_jobs,
            'quarantined_accounts' => (int) $counts->quarantined_accounts,
        ];
    }

    private function dailyTotals(Carbon $day, object $accounts, object $joki, array $actions): array
    {
        return [
            'date' => $day->toDateString(),
            'paid_count' => (int) $accounts->day_paid_count + (int) $joki->day_paid_count,
            'gross' => (int) $accounts->day_gross + (int) $joki->day_gross,
            'refund' => (int) $accounts->day_refund + (int) $joki->day_refund,
            'actions' => $actions,
        ];
    }

    private function line(string $label, object $row): array
    {
        return [
            'label' => $label, 'count' => (int) $row->paid_count, 'gross' => (int) $row->gross,
            'refund' => (int) $row->refund, 'net' => (int) $row->gross - (int) $row->refund,
        ];
    }

    private function pct(int $part, int $total): ?float
    {
        return $total > 0 ? round($part / $total * 100, 1) : null;
    }

    // Rata-rata waktu balasan pertama staf, dengan batas 2.000 pesan dalam periode.
    private function chatResponseMinutes(Carbon $from, Carbon $until): ?float
    {
        $messages = ChatMessage::join('conversations', 'conversations.id', '=', 'chat_messages.conversation_id')
            ->where('chat_messages.created_at', '>=', $from)->where('chat_messages.created_at', '<', $until)
            ->orderBy('chat_messages.conversation_id')->orderBy('chat_messages.id')->limit(2000)
            ->get(['chat_messages.conversation_id', 'chat_messages.user_id', 'chat_messages.created_at', 'conversations.user_id as customer_id']);

        $waits = [];
        $waitingSince = [];
        foreach ($messages as $message) {
            $fromCustomer = (int) $message->user_id === (int) $message->customer_id;
            if ($fromCustomer && ! isset($waitingSince[$message->conversation_id])) {
                $waitingSince[$message->conversation_id] = $message->created_at;
            } elseif (! $fromCustomer && isset($waitingSince[$message->conversation_id])) {
                $waits[] = $waitingSince[$message->conversation_id]->diffInSeconds($message->created_at) / 60;
                unset($waitingSince[$message->conversation_id]);
            }
        }

        return $waits ? round(array_sum($waits) / count($waits), 1) : null;
    }
}
