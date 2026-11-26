<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DitusiTransaction;
use App\Services\DitusiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Yajra\DataTables\DataTables;

class DitusiTransactionController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('read topup');

        if ($request->ajax()) {
            $data = DitusiTransaction::with('user')->latest();

            if ($request->filled('status')) {
                $data->where('status', $request->status);
            }

            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('amount', fn ($row) => 'Rp ' . number_format($row->gross_amount ?? $row->initial_price ?? 0, 0, ',', '.'))
                ->editColumn('status', fn ($row) => match ($row->status) {
                    'SUCCESS' => '<span class="badge bg-success">Success</span>',
                    'PENDING ORDER' => '<span class="badge bg-warning">Pending</span>',
                    'PROCESS' => '<span class="badge bg-info">Process</span>',
                    'REFUNDED' => '<span class="badge bg-danger">Refunded</span>',
                    default => '<span class="badge bg-secondary">' . $row->status . '</span>',
                })
                ->editColumn('created_at', fn ($row) => $row->created_at->format('d M Y H:i'))
                ->rawColumns(['status'])
                ->toJson();
        }

        $title = 'DITUSI Transactions';
        return view('admin.ditusi.transactions.index', compact('title'));
    }

    public function show($id)
    {
        Gate::authorize('read topup');

        $transaction = DitusiTransaction::with('user')->findOrFail($id);
        $title = 'Detail Transaksi: ' . $transaction->reference_id;
        return view('admin.ditusi.transactions.show', compact('transaction', 'title'));
    }

    public function syncStatus($id, DitusiService $ditusi)
    {
        Gate::authorize('update topup');

        $transaction = DitusiTransaction::findOrFail($id);

        if (!$transaction->ditusi_transaction_id) {
            return response()->json(['success' => false, 'message' => 'No DITUSI transaction ID to check']);
        }

        try {
            $response = $ditusi->checkTransaction($transaction->ditusi_transaction_id);

            if (isset($response['data']['status'])) {
                $transaction->update([
                    'status' => $response['data']['status'],
                    'gross_amount' => $response['data']['gross_amount'] ?? $transaction->gross_amount,
                    'error_message' => $response['data']['errorMessage'] ?? null,
                ]);
            }

            return response()->json(['success' => true, 'status' => $transaction->fresh()->status]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
