<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\JokiOrder;
use App\Models\RefundRequest;
use App\Models\Review;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Response;

/**
 * Phase 5 — laporan keuangan & KPI (PRD §11 "Finance dan indikator"):
 * omzet = pembayaran terkonfirmasi (basis paid_at); refund tercatat terpisah (basis refunded_at);
 * bersih = omzet − refund. Estimasi margin akun = omzet bersih akun − modal (harga_beli) akun yang tidak direfund.
 * Biaya gateway Xendit & biaya penjoki belum dihitung (tarif/komisi belum ditetapkan owner). Pending ≠ omzet.
 */
class FinanceReportController extends Controller
{
    private const PAID_TX = ['paid', 'exception', 'refund_pending', 'refunded'];
    private const PAID_JOKI = ['paid', 'refund_pending', 'refunded'];

    public function index(Request $request)
    {
        Gate::authorize('read finance/report');
        $title = 'Laporan & KPI';
        [$from, $to] = $this->period($request);

        $report = $this->build($from, $to);

        return view('finance.report', compact('title', 'report', 'from', 'to'));
    }

    // CSV buku besar sederhana: pembayaran & refund kedua lini dalam periode
    public function export(Request $request)
    {
        Gate::authorize('read finance/report');
        [$from, $to] = $this->period($request);
        $rows = $this->ledger($from, $to);

        activity('finance')->causedBy($request->user())
            ->withProperties(['from' => $from->toDateString(), 'to' => $to->toDateString(), 'rows' => count($rows)])->log('ekspor laporan keuangan');

        return Response::streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'Lini', 'Jenis', 'No. Referensi', 'Pembeli', 'Metode', 'Masuk (IDR)', 'Keluar/Refund (IDR)', 'Ref. Transfer']);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'Laporan_Keuangan_' . $from->format('Ymd') . '_' . $to->format('Ymd') . '.csv', ['Content-Type' => 'text/csv']);
    }

    private function period(Request $request): array
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();

        return [$from, $to];
    }

    private function build(Carbon $from, Carbon $to): array
    {
        $txPaid = Transaction::whereIn('status', self::PAID_TX)->whereBetween('paid_at', [$from, $to]);
        $txGross = (int) (clone $txPaid)->sum(DB::raw('coalesce(paid_amount, amount)'));
        $txRefund = (int) Transaction::where('status', 'refunded')->whereBetween('refunded_at', [$from, $to])->sum('refund_amount');
        // Modal akun yang terjual (tidak direfund/exception) dalam periode
        $txCost = (int) Transaction::where('transactions.status', 'paid')->whereBetween('transactions.paid_at', [$from, $to])
            ->join('akun_game', 'akun_game.id', '=', 'transactions.akun_game_id')->sum('akun_game.harga_beli');
        $txNetSold = (int) Transaction::where('status', 'paid')->whereBetween('paid_at', [$from, $to])->sum(DB::raw('coalesce(paid_amount, amount)'));

        $jokiPaid = JokiOrder::whereIn('payment_status', self::PAID_JOKI)->whereBetween('paid_at', [$from, $to]);
        $jokiGross = (int) (clone $jokiPaid)->sum(DB::raw('coalesce(paid_amount, amount)'));
        $jokiRefund = (int) JokiOrder::where('payment_status', 'refunded')->whereBetween('refunded_at', [$from, $to])->sum('refund_amount');

        $txCreated = Transaction::whereBetween('created_at', [$from, $to])->count();
        $jokiCreated = JokiOrder::whereBetween('created_at', [$from, $to])->count();
        $txPaidCount = (clone $txPaid)->count();
        $jokiPaidCount = (clone $jokiPaid)->count();
        $jokiDone = JokiOrder::where('status', 'completed')->whereBetween('completed_at', [$from, $to])->count();
        $jokiCancelledPaid = JokiOrder::where('status', 'cancelled')->whereIn('payment_status', ['refund_pending', 'refunded'])
            ->whereBetween('cancelled_at', [$from, $to])->count();
        $refundCount = RefundRequest::whereBetween('created_at', [$from, $to])->count();
        $reviews = Review::published()->whereBetween('created_at', [$from, $to]);

        return [
            'lines' => [
                'akun' => ['label' => 'Pembelian Akun', 'count' => $txPaidCount, 'gross' => $txGross, 'refund' => $txRefund,
                    'net' => $txGross - $txRefund, 'cost' => $txCost, 'margin' => $txNetSold - $txCost],
                'joki' => ['label' => 'Jasa Joki', 'count' => $jokiPaidCount, 'gross' => $jokiGross, 'refund' => $jokiRefund,
                    'net' => $jokiGross - $jokiRefund, 'cost' => null, 'margin' => null],
            ],
            'pending' => [
                'akun' => ['count' => Transaction::where('status', 'pending')->count(), 'sum' => (int) Transaction::where('status', 'pending')->sum('amount')],
                'joki' => ['count' => JokiOrder::where('payment_status', 'pending')->count(), 'sum' => (int) JokiOrder::where('payment_status', 'pending')->sum('amount')],
                'refund_open' => (int) RefundRequest::whereIn('status', RefundRequest::OPEN)->sum('amount'),
            ],
            'kpi' => [
                'conversion_akun' => $this->pct($txPaidCount, $txCreated),
                'conversion_joki' => $this->pct($jokiPaidCount, $jokiCreated),
                'joki_completion' => $this->pct($jokiDone, $jokiDone + $jokiCancelledPaid),
                'refund_rate' => $this->pct($refundCount, $txPaidCount + $jokiPaidCount),
                'rating_avg' => ($c = (clone $reviews)->count()) ? round((clone $reviews)->avg('rating'), 1) : null,
                'rating_count' => $c,
                'chat_response_minutes' => $this->chatResponseMinutes($from, $to),
                'refund_overdue' => RefundRequest::whereIn('status', RefundRequest::OPEN)->get()->filter->isOverdue()->count(),
                'failed_jobs' => DB::table('failed_jobs')->count(),
                'joki_unassigned' => JokiOrder::where('status', 'queued')->whereNull('assigned_user_id')->count(),
            ],
        ];
    }

    private function pct(int $part, int $total): ?float
    {
        return $total > 0 ? round($part / $total * 100, 1) : null;
    }

    /**
     * Rata-rata waktu balasan pertama (menit): pesan pembeli yang memulai giliran → balasan pertama dari staf.
     * Dibatasi 2.000 pesan terbaru dalam periode agar ringan.
     */
    private function chatResponseMinutes(Carbon $from, Carbon $to): ?float
    {
        $messages = ChatMessage::join('conversations', 'conversations.id', '=', 'chat_messages.conversation_id')
            ->whereBetween('chat_messages.created_at', [$from, $to])
            ->orderBy('chat_messages.conversation_id')->orderBy('chat_messages.id')->limit(2000)
            ->get(['chat_messages.conversation_id', 'chat_messages.user_id', 'chat_messages.created_at', 'conversations.user_id as customer_id']);

        $waits = [];
        $waitingSince = [];
        foreach ($messages as $m) {
            $fromCustomer = (int) $m->user_id === (int) $m->customer_id;
            if ($fromCustomer && ! isset($waitingSince[$m->conversation_id])) {
                $waitingSince[$m->conversation_id] = $m->created_at;
            } elseif (! $fromCustomer && isset($waitingSince[$m->conversation_id])) {
                $waits[] = $waitingSince[$m->conversation_id]->diffInSeconds($m->created_at) / 60;
                unset($waitingSince[$m->conversation_id]);
            }
        }

        return $waits ? round(array_sum($waits) / count($waits), 1) : null;
    }

    private function ledger(Carbon $from, Carbon $to): array
    {
        $rows = [];
        Transaction::with('user')->whereIn('status', self::PAID_TX)->whereBetween('paid_at', [$from, $to])->get()
            ->each(function ($t) use (&$rows) {
                $rows[] = [$t->paid_at->format('Y-m-d H:i'), 'Akun', 'Pembayaran', $t->transaction_id, $t->user?->email, $t->payment_method, (int) ($t->paid_amount ?? $t->amount), 0, ''];
            });
        Transaction::with('user')->where('status', 'refunded')->whereBetween('refunded_at', [$from, $to])->get()
            ->each(function ($t) use (&$rows) {
                $rows[] = [$t->refunded_at->format('Y-m-d H:i'), 'Akun', 'Refund', $t->transaction_id, $t->user?->email, '', 0, (int) $t->refund_amount, $t->refund_reference];
            });
        JokiOrder::with('user')->whereIn('payment_status', self::PAID_JOKI)->whereBetween('paid_at', [$from, $to])->get()
            ->each(function ($o) use (&$rows) {
                $rows[] = [$o->paid_at->format('Y-m-d H:i'), 'Joki', 'Pembayaran', $o->order_number, $o->user?->email, $o->payment_method, (int) ($o->paid_amount ?? $o->amount), 0, ''];
            });
        JokiOrder::with('user')->where('payment_status', 'refunded')->whereBetween('refunded_at', [$from, $to])->get()
            ->each(function ($o) use (&$rows) {
                $rows[] = [$o->refunded_at->format('Y-m-d H:i'), 'Joki', 'Refund', $o->order_number, $o->user?->email, '', 0, (int) $o->refund_amount, $o->refund_reference];
            });

        usort($rows, fn ($a, $b) => strcmp($a[0], $b[0]));

        return $rows;
    }
}
