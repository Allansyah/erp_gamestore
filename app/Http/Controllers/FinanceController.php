<?php

namespace App\Http\Controllers;

use App\DataTables\TransactionDataTable;
use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Support\Csv;
use App\Support\Finance\FinanceMetrics;
use App\Support\Finance\TransactionFilter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Response;

class FinanceController extends Controller
{
    public function index(Request $request, TransactionDataTable $dataTable, FinanceMetrics $metrics)
    {
        Gate::authorize('read finance');
        TransactionFilter::validateDates($request);

        if ($request->ajax() && $request->wantsJson()) {
            return $dataTable->render('finance.index');
        }

        $title = 'Finance';
        $from = TransactionFilter::date($request, 'date_from') ?? now()->startOfMonth();
        $to = TransactionFilter::date($request, 'date_to') ?? now()->startOfDay();
        $overview = $metrics->overview($from, $to);

        $totalTransactions = TransactionFilter::apply(Transaction::query(), $request)->count();
        $totalRevenue = $overview['akun']['gross'];
        $paidCount = $overview['akun']['count'];
        $todayRevenue = $overview['akun']['today_gross'];
        $avgOrder = $paidCount > 0 ? round($totalRevenue / $paidCount) : 0;

        $paymentMethods = Transaction::whereNotNull('payment_method')
            ->where('payment_method', '!=', '')
            ->distinct()
            ->pluck('payment_method');

        // Phase 3: ringkasan jasa joki (refund joki diproses di halaman Order Joki)
        $joki = [
            'revenue' => $overview['joki']['gross'],
            'paid_count' => $overview['joki']['count'],
            'refund_pending' => $overview['joki']['refund_pending'],
            'refunded' => $overview['joki']['refund'],
            'recent' => JokiOrder::whereIn('payment_status', FinanceMetrics::PAID_JOKI)->whereNotNull('paid_at')
                ->with('user')->latest('paid_at')->limit(10)->get(),
        ];

        return $dataTable->render('finance.index', compact(
            'joki',
            'title',
            'from',
            'to',
            'totalRevenue',
            'totalTransactions',
            'todayRevenue',
            'avgOrder',
            'paymentMethods'
        ));
    }

    public function detail($id)
    {
        Gate::authorize('read finance');

        $transaction = Transaction::with(['akunGame.game', 'akunGame.kategoriAkun', 'akunGame.server', 'user'])
            ->findOrFail($id);

        $paymentDetails = $transaction->payment_details;

        return response()->json([
            'id' => $transaction->id,
            'transaction_id' => $transaction->transaction_id,
            'amount' => number_format($transaction->amount, 0, ',', '.'),
            'amount_raw' => $transaction->amount,
            'status' => $transaction->status,
            'payment_method' => $transaction->payment_method ?? '-',
            'payment_link' => $transaction->payment_link,
            'paid_at' => $transaction->paid_at ? $transaction->paid_at->format('d M Y H:i') . ' WIB' : '-',
            'created_at' => $transaction->created_at->format('d M Y H:i') . ' WIB',
            'expired_at' => $transaction->expired_at ? $transaction->expired_at->format('d M Y H:i') . ' WIB' : '-',
            'buyer' => [
                'name' => $transaction->user->name ?? '-',
                'email' => $transaction->user->email ?? '-',
            ],
            'product' => [
                'judul' => $transaction->akunGame->judul ?? '-',
                'game' => $transaction->akunGame->game->name ?? '-',
                'kategori' => $transaction->akunGame->kategoriAkun->nama_tipe ?? '-',
                'server' => $transaction->akunGame->server->name ?? '-',
            ],
            'payment_details' => $paymentDetails,
            'refund' => [
                'amount' => $transaction->refund_amount,
                'reason' => $transaction->refund_reason,
                'reference' => $transaction->refund_reference,
                'requested_at' => $transaction->refund_requested_at?->format('d M Y H:i'),
                'refunded_at' => $transaction->refunded_at?->format('d M Y H:i'),
            ],
            'can_manage_refund' => Gate::allows('update finance/refunds'),
        ]);
    }

    public function export(Request $request)
    {
        Gate::authorize('read finance');

        TransactionFilter::validateDates($request);
        $transactions = TransactionFilter::apply(Transaction::with(['akunGame.game', 'user']), $request)
            ->latest('transactions.created_at')->orderByDesc('transactions.id');

        $csvHeader = ['ID', 'Transaction ID', 'Pembeli', 'Email', 'Produk', 'Game', 'Jumlah (IDR)', 'Status', 'Metode Pembayaran', 'Tanggal Bayar', 'Tanggal Dibuat'];

        $callback = function () use ($transactions, $csvHeader) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $csvHeader, escape: '');

            foreach ($transactions->lazy() as $tx) {
                fputcsv($handle, array_map(Csv::safe(...), [
                    $tx->id,
                    $tx->transaction_id,
                    $tx->user->name ?? '-',
                    $tx->user->email ?? '-',
                    $tx->akunGame->judul ?? '-',
                    $tx->akunGame->game->name ?? '-',
                    $tx->amount,
                    strtoupper($tx->status),
                    strtoupper($tx->payment_method ?? '-'),
                    $tx->paid_at ? $tx->paid_at->format('d M Y H:i') : '-',
                    $tx->created_at->format('d M Y H:i'),
                ]), escape: '');
            }

            fclose($handle);
        };

        $filename = 'Finance_' . Carbon::now()->format('Ymd_His') . '.csv';

        return Response::stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }
}
