<?php

namespace App\Http\Controllers;

use App\DataTables\TransactionDataTable;
use App\Models\JokiOrder;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Response;

class FinanceController extends Controller
{
    public function index(TransactionDataTable $dataTable)
    {
        Gate::authorize('read finance');
        $title = 'Finance';

        $query = Transaction::with(['akunGame.game', 'user']);

        if (request()->filled('date_from')) {
            $query->whereDate('created_at', '>=', request('date_from'));
        }
        if (request()->filled('date_to')) {
            $query->whereDate('created_at', '<=', request('date_to'));
        }
        if (request()->filled('status') && request('status') !== 'all') {
            $query->where('status', request('status'));
        }
        if (request()->filled('payment_method') && request('payment_method') !== 'all') {
            $query->where('payment_method', request('payment_method'));
        }
        if (request()->filled('search_query')) {
            $search = request('search_query');
            $query->where(function ($q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($q2) use ($search) {
                      $q2->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $totalRevenue = (clone $query)->where('status', 'paid')->sum('amount');
        $totalTransactions = (clone $query)->count();
        $paidCount = (clone $query)->where('status', 'paid')->count();
        $todayRevenue = Transaction::where('status', 'paid')
            ->whereDate('paid_at', Carbon::today())
            ->sum('amount');
        $avgOrder = $paidCount > 0 ? round($totalRevenue / $paidCount) : 0;

        $paymentMethods = Transaction::whereNotNull('payment_method')
            ->where('payment_method', '!=', '')
            ->distinct()
            ->pluck('payment_method');

        // Phase 3: ringkasan jasa joki (refund joki diproses di halaman Order Joki)
        $jokiPaid = JokiOrder::whereIn('payment_status', ['paid', 'refund_pending', 'refunded']);
        $joki = [
            'revenue' => JokiOrder::where('payment_status', 'paid')->sum('amount'),
            'paid_count' => (clone $jokiPaid)->count(),
            'refund_pending' => JokiOrder::where('payment_status', 'refund_pending')->count(),
            'refunded' => JokiOrder::where('payment_status', 'refunded')->sum('refund_amount'),
            'recent' => (clone $jokiPaid)->with('user')->latest('paid_at')->limit(10)->get(),
        ];

        return $dataTable->render('finance.index', compact(
            'joki',
            'title',
            'totalRevenue',
            'totalTransactions',
            'paidCount',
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
            'can_manage_refund' => Gate::allows('update finance'),
        ]);
    }

    /**
     * PAY-06: ajukan refund untuk transaksi paid/exception (dana belum dikembalikan).
     */
    public function refundRequest(Request $request, $id)
    {
        Gate::authorize('update finance');
        $data = $request->validate([
            'refund_amount' => ['required', 'integer', 'min:1'],
            'refund_reason' => ['required', 'string', 'max:1000'],
        ]);

        return $this->refundTransition($id, ['paid', 'exception'], function (Transaction $tx) use ($data) {
            if ($data['refund_amount'] > ($tx->paid_amount ?? $tx->amount)) {
                abort(422, 'Nominal refund melebihi nominal yang dibayar.');
            }

            return [
                'status_before_refund' => $tx->status,
                'status' => 'refund_pending',
                'refund_amount' => $data['refund_amount'],
                'refund_reason' => $data['refund_reason'],
                'refund_requested_at' => now(),
            ];
        }, 'refund diajukan', fn (Transaction $tx) => \App\Services\RefundService::adminInitiated($tx, auth()->user(), $data['refund_reason'], (int) $data['refund_amount']));
    }

    /**
     * PAY-06: tandai refunded HANYA setelah dana benar-benar dikembalikan (wajib referensi bukti).
     */
    public function refundConfirm(Request $request, $id)
    {
        Gate::authorize('update finance');
        $data = $request->validate([
            'refund_reference' => ['required', 'string', 'max:255'],
        ]);

        return $this->refundTransition($id, ['refund_pending'], fn () => [
            'status' => 'refunded',
            'refund_reference' => $data['refund_reference'],
            'refunded_at' => now(),
            'refunded_by' => auth()->id(),
        ], 'refund dikonfirmasi selesai', fn (Transaction $tx) => \App\Services\RefundService::closeOpenFor($tx, auth()->user(), 'completed', $data['refund_reference']));
    }

    /**
     * PAY-06: refund gagal/dibatalkan → kembali ke review manual (exception).
     */
    public function refundCancel($id)
    {
        Gate::authorize('update finance');

        return $this->refundTransition($id, ['refund_pending'], fn () => [
            'status' => 'exception',
        ], 'refund dibatalkan, kembali ke review', fn (Transaction $tx) => \App\Services\RefundService::closeOpenFor($tx, auth()->user(), 'rejected', null, 'Refund dibatalkan admin di Finance; transaksi kembali ke review.'));
    }

    // Transisi status refund atomik + activity log; $after menyelaraskan pengajuan refund (menu Finance › Refund)
    private function refundTransition($id, array $allowedFrom, callable $updates, string $logMessage, ?callable $after = null)
    {
        $transaction = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $allowedFrom, $updates) {
            $tx = Transaction::whereKey($id)->lockForUpdate()->firstOrFail();

            if (! in_array($tx->status, $allowedFrom, true)) {
                abort(422, "Status {$tx->status} tidak bisa diproses untuk aksi ini.");
            }

            $from = $tx->status;
            $tx->update($updates($tx));

            return [$tx, $from];
        });

        [$tx, $from] = $transaction;
        activity('refund')->performedOn($tx)->causedBy(auth()->user())
            ->withProperties(['from' => $from, 'to' => $tx->status, 'refund_amount' => $tx->refund_amount])
            ->log($logMessage);

        if ($after) {
            $after($tx);
        }

        return response()->json(['success' => true, 'status' => $tx->status]);
    }

    public function export(Request $request)
    {
        Gate::authorize('read finance');

        $query = Transaction::with(['akunGame.game', 'user']);

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('payment_method') && $request->payment_method !== 'all') {
            $query->where('payment_method', $request->payment_method);
        }
        if ($request->filled('search_query')) {
            $search = $request->search_query;
            $query->where(function ($q) use ($search) {
                $q->where('transaction_id', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($q2) use ($search) {
                      $q2->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $transactions = $query->orderBy('created_at', 'desc')->get();

        $csvHeader = ['ID', 'Transaction ID', 'Pembeli', 'Email', 'Produk', 'Game', 'Jumlah (IDR)', 'Status', 'Metode Pembayaran', 'Tanggal Bayar', 'Tanggal Dibuat'];

        $callback = function () use ($transactions, $csvHeader) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $csvHeader);

            foreach ($transactions as $tx) {
                fputcsv($handle, [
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
                ]);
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
