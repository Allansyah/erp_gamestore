<?php

namespace App\Http\Controllers;

use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Models\AkunGame;
use App\Models\KategoriGame;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        Gate::authorize('read dashboard');

        $title = 'Dashboard';
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        $currentMonthPaid = Transaction::where('status', 'paid')
            ->whereBetween('paid_at', [$startOfMonth, $now])->count();
        $lastMonthPaid = Transaction::where('status', 'paid')
            ->whereBetween('paid_at', [$startOfLastMonth, $endOfLastMonth])->count();

        $currentMonthRevenue = Transaction::where('status', 'paid')
            ->whereBetween('paid_at', [$startOfMonth, $now])->sum('amount');
        $lastMonthRevenue = Transaction::where('status', 'paid')
            ->whereBetween('paid_at', [$startOfLastMonth, $endOfLastMonth])->sum('amount');

        $totalTransactions = Transaction::count();
        $paidTransactions = Transaction::where('status', 'paid')->count();
        $conversionRate = $totalTransactions > 0 ? round(($paidTransactions / $totalTransactions) * 100, 1) : 0;

        $avgOrderValue = $paidTransactions > 0 ? round(Transaction::where('status', 'paid')->sum('amount') / $paidTransactions) : 0;

        $revenueGrowth = $lastMonthRevenue > 0
            ? round((($currentMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 1)
            : ($currentMonthRevenue > 0 ? 100 : 0);

        $transactionGrowth = $lastMonthPaid > 0
            ? round((($currentMonthPaid - $lastMonthPaid) / $lastMonthPaid) * 100, 1)
            : ($currentMonthPaid > 0 ? 100 : 0);

        $recentTransactions = Transaction::with('akunGame.game', 'user')
            ->where('status', 'paid')
            ->orderBy('paid_at', 'desc')
            ->limit(5)
            ->get();

        $revenueByGame = Transaction::where('transactions.status', 'paid')
            ->join('akun_game', 'transactions.akun_game_id', '=', 'akun_game.id')
            ->join('kategori_game', 'akun_game.game_id', '=', 'kategori_game.id')
            ->select('kategori_game.name as game_name', DB::raw('SUM(transactions.amount) as total'))
            ->groupBy('kategori_game.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $statusCounts = Transaction::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get();

        $chart30Days = $this->getRevenueLast30Days();

        // Phase 3: ringkasan jasa joki
        $jokiStats = [
            'revenue_month' => JokiOrder::where('payment_status', 'paid')->whereBetween('paid_at', [$startOfMonth, $now])->sum('amount'),
            'active' => JokiOrder::whereIn('status', ['queued', 'assigned', 'in_progress', 'awaiting_confirmation'])->count(),
            'unassigned' => JokiOrder::where('status', 'queued')->whereNull('assigned_user_id')->count(),
            'disputed' => JokiOrder::where('status', 'disputed')->count(),
            'refund_pending' => JokiOrder::where('payment_status', 'refund_pending')->count(),
        ];

        return view('dashboard', compact(
            'jokiStats',
            'title',
            'currentMonthRevenue',
            'lastMonthRevenue',
            'revenueGrowth',
            'transactionGrowth',
            'currentMonthPaid',
            'conversionRate',
            'avgOrderValue',
            'recentTransactions',
            'revenueByGame',
            'statusCounts',
            'chart30Days'
        ));
    }

    private function getRevenueLast30Days()
    {
        $days = collect();
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $days->push([
                'date' => $date->format('d M'),
                'revenue' => (int) Transaction::where('status', 'paid')
                    ->whereDate('paid_at', $date)
                    ->sum('amount'),
                'count' => Transaction::where('status', 'paid')
                    ->whereDate('paid_at', $date)
                    ->count(),
            ]);
        }
        return $days;
    }
}
