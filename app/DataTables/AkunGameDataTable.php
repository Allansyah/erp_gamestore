<?php

namespace App\DataTables;

use App\Models\AkunGame;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Services\DataTable;
use Illuminate\Support\Str;

class AkunGameDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->addColumn('image_display', function ($row) {
                if ($row->image_url) {
                    return '<img src="' . $row->image_url . '" class="img-thumbnail" width="50" height="50" style="object-fit: cover; border-radius: 8px;">';
                }
                return '<span class="text-muted">-</span>';
            })
            ->addColumn('judul_display', function ($row) {
                return $row->judul ? '<span title="' . e($row->judul) . '">' . Str::limit($row->judul, 50) . '</span>' : '-';
            })
            ->addColumn('unique_code_display', function ($row) {
                return '<span class="badge badge-dark font-mono">' . e($row->unique_code) . '</span>';
            })
            ->addColumn('game', fn($row) => $row->game->name ?? '-')
            ->addColumn('harga_jual_format', function ($row) {
                return 'Rp ' . number_format($row->harga_jual, 0, ',', '.');
            })
            ->addColumn('status_display', function ($row) {
                $badgeClass = $row->status === 'ready' ? 'success' : ($row->status === 'sold' ? 'danger' : 'warning');
                return '<span class="badge badge-light-' . $badgeClass . '">' . ucfirst($row->status) . '</span>';
            })
            ->addColumn('action', function ($row) {
                $btn = '<button class="btn btn-sm btn-primary edit me-1" data-id="' . $row->id . '" title="Edit"><i class="fas fa-edit"></i></button>';
                $btn .= '<button class="btn btn-sm btn-info detail me-1" data-id="' . $row->id . '" title="Detail"><i class="fas fa-eye"></i></button>';
                if ($row->status === 'ready') {
                    $btn .= '<button class="btn btn-sm btn-warning sold me-1" data-id="' . $row->id . '" title="Terjual"><i class="fas fa-tag"></i></button>';
                }
                $btn .= '<button class="btn btn-sm btn-danger delete" data-id="' . $row->id . '" title="Hapus"><i class="fas fa-trash"></i></button>';
                return $btn;
            })
            ->rawColumns(['image_display', 'judul_display', 'status_display', 'unique_code_display', 'action']);
    }

    public function query(AkunGame $model): QueryBuilder
    {
        $query = $model->with(['game'])->newQuery();

        // Filter berdasarkan game_id (dari request)
        if (request()->filled('game_id')) {
            $query->where('game_id', request()->game_id);
        }
        // Filter berdasarkan status (dari request)
        if (request()->filled('status')) {
            $query->where('status', request()->status);
        }

        return $query;
    }

    public function html()
    {
        return $this->builder()
            ->setTableId('akun-game-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(1)
            ->parameters([
                'scrollX' => true,
                'responsive' => false,
                'pageLength' => 10,
                'lengthMenu' => [[10, 25, 50, -1], [10, 25, 50, "All"]]
            ]);
    }

    protected function getColumns()
    {
        return [
            ['data' => 'DT_RowIndex', 'title' => 'No', 'className' => 'text-center', 'width' => '50', 'orderable' => false, 'searchable' => false],
            ['data' => 'image_display', 'title' => 'Gambar', 'orderable' => false, 'searchable' => false, 'width' => '80'],
            ['data' => 'judul_display', 'name' => 'judul', 'title' => 'Judul', 'orderable' => true, 'searchable' => true, 'width' => '200'],
            ['data' => 'unique_code_display', 'name' => 'unique_code', 'title' => 'Kode Akun', 'orderable' => true, 'searchable' => true, 'width' => '150'],
            ['data' => 'game', 'name' => 'game.name', 'title' => 'Game', 'orderable' => true, 'searchable' => true, 'width' => '120'],
            ['data' => 'harga_jual_format', 'name' => 'harga_jual', 'title' => 'Harga Jual', 'orderable' => true, 'searchable' => false, 'width' => '120'],
            ['data' => 'status_display', 'title' => 'Status', 'orderable' => false, 'searchable' => false, 'width' => '100'],
            ['data' => 'action', 'title' => 'Aksi', 'orderable' => false, 'searchable' => false, 'className' => 'text-center', 'width' => '120'],
        ];
    }

    protected function filename(): string
    {
        return 'AkunGame_' . date('YmdHis');
    }
}