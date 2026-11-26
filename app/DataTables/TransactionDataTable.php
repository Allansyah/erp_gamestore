<?php

namespace App\DataTables;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class TransactionDataTable extends DataTable
{
    protected $filtersApplied = false;

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        $query = Transaction::query()
            ->with(['akunGame.game', 'user'])
            ->select([
                'transactions.id',
                'transactions.transaction_id',
                'transactions.amount',
                'transactions.status',
                'transactions.payment_method',
                'transactions.paid_at',
                'transactions.created_at',
                'transactions.akun_game_id',
                'transactions.user_id',
            ]);

        if (request()->filled('date_from')) {
            $query->whereDate('transactions.created_at', '>=', request('date_from'));
        }
        if (request()->filled('date_to')) {
            $query->whereDate('transactions.created_at', '<=', request('date_to'));
        }
        if (request()->filled('status') && request('status') !== 'all') {
            $query->where('transactions.status', request('status'));
        }
        if (request()->filled('payment_method') && request('payment_method') !== 'all') {
            $query->where('transactions.payment_method', request('payment_method'));
        }
        if (request()->filled('search_query')) {
            $search = request('search_query');
            $query->where(function ($q) use ($search) {
                $q->where('transactions.transaction_id', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($q2) use ($search) {
                      $q2->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        return (new EloquentDataTable($query))
            // Escape data dari user (nama/email pelanggan) agar tidak terjadi XSS di panel admin
            ->addColumn('buyer', function ($row) {
                $name = e($row->user->name ?? '-');
                $email = e($row->user->email ?? '');
                return '<div class="fw-semibold fs-7">' . $name . '</div>
                        <div class="fs-8 text-muted">' . $email . '</div>';
            })
            ->addColumn('product', function ($row) {
                $judul = e($row->akunGame->judul ?? '-');
                $game = e($row->akunGame->game->name ?? '');
                return '<div class="fw-semibold fs-7">' . $judul . '</div>
                        <div class="fs-8 text-muted">' . $game . '</div>';
            })
            ->editColumn('amount', function ($row) {
                return '<span class="fw-bold">Rp ' . number_format($row->amount, 0, ',', '.') . '</span>';
            })
            ->editColumn('status', function ($row) {
                $map = [
                    'paid'    => ['badge-light-success', 'LUNAS'],
                    'pending' => ['badge-light-warning', 'PENDING'],
                    'failed'  => ['badge-light-danger', 'GAGAL'],
                    'expired' => ['badge-light-secondary', 'EXPIRED'],
                    'cancelled' => ['badge-light-secondary', 'DIBATALKAN'],
                    'exception' => ['badge-light-danger', 'PERLU REVIEW'],
                    'refund_pending' => ['badge-light-info', 'REFUND DIPROSES'],
                    'refunded' => ['badge-light-dark', 'REFUNDED'],
                ];
                [$cls, $label] = $map[$row->status] ?? ['badge-light-secondary', strtoupper($row->status)];
                return '<span class="badge py-3 px-4 fs-7 ' . $cls . '">
                            <i class="fas fa-circle" style="font-size:5px;"></i> ' . $label . '
                        </span>';
            })
            ->editColumn('payment_method', function ($row) {
                return $row->payment_method
                    ? '<span class="badge py-3 px-4 fs-7 badge-light-primary">' . e(strtoupper($row->payment_method)) . '</span>'
                    : '<span class="text-muted">-</span>';
            })
            ->editColumn('created_at', function ($row) {
                return '<div class="fs-7 fw-semibold">' . $row->created_at->format('d M Y') . '</div>
                        <div class="fs-8 text-muted">' . $row->created_at->format('H:i') . ' WIB</div>';
            })
            ->addColumn('action', function ($row) {
                return '<button class="btn btn-icon btn-active-light-primary btn-sm view-detail"
                            data-id="' . $row->id . '"
                            data-txid="' . $row->transaction_id . '"
                            data-amount="' . number_format($row->amount, 0, ',', '.') . '"
                            data-status="' . $row->status . '"
                            data-buyer="' . e($row->user->name ?? '-') . '"
                            data-email="' . e($row->user->email ?? '-') . '"
                            data-product="' . e($row->akunGame->judul ?? '-') . '"
                            data-game="' . e($row->akunGame->game->name ?? '-') . '"
                            data-method="' . e($row->payment_method ?? '-') . '"
                            data-paid="' . ($row->paid_at ? $row->paid_at->format('d M Y H:i') : '-') . '"
                            data-created="' . $row->created_at->format('d M Y H:i') . '"
                            title="Detail">
                            <i class="fas fa-eye text-primary"></i>
                        </button>';
            })
            ->rawColumns(['buyer', 'product', 'amount', 'status', 'payment_method', 'created_at', 'action'])
            ->setRowId('id');
    }

    public function query(Transaction $model): QueryBuilder
    {
        return $model->newQuery();
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
                    ->setTableId('transaction-table')
                    ->columns($this->getColumns())
                    ->minifiedAjax()
                    ->orderBy(0, 'desc')
                    ->selectStyleSingle()
                    ->buttons([
                        Button::make('excel')->extend('excel')->text('<i class="fas fa-file-excel me-1"></i> Excel'),
                        Button::make('csv')->extend('csv')->text('<i class="fas fa-file-csv me-1"></i> CSV'),
                        Button::make('print')->extend('print')->text('<i class="fas fa-print me-1"></i> Print'),
                        Button::make('reset')->text('<i class="fas fa-redo me-1"></i> Reset'),
                    ]);
    }

    public function getColumns(): array
    {
        return [
            Column::computed('action')
                  ->exportable(false)
                  ->printable(false)
                  ->width(50)
                  ->addClass('text-center'),
            Column::make('transaction_id')
                  ->title('Transaksi ID')
                  ->width(200),
            Column::computed('buyer')
                  ->title('Pembeli')
                  ->width(180),
            Column::computed('product')
                  ->title('Produk')
                  ->width(180),
            Column::computed('amount')
                  ->title('Jumlah')
                  ->width(130),
            Column::computed('status')
                  ->title('Status')
                  ->width(100),
            Column::computed('payment_method')
                  ->title('Metode')
                  ->width(100),
            Column::computed('created_at')
                  ->title('Tanggal')
                  ->width(120),
        ];
    }

    protected function filename(): string
    {
        return 'Transaksi_' . date('YmdHis');
    }
}
