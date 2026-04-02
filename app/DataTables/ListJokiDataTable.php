<?php

namespace App\DataTables;

use App\Models\ListJoki;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Services\DataTable;

class ListJokiDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()

            ->addColumn('game', fn($row) => $row->game->name ?? '-')
            // DIHAPUS: ->addColumn('kategori', ...)

            ->addColumn('harga_format', function ($row) {
                return 'Rp ' . number_format($row->harga, 0, ',', '.');
            })

            ->addColumn('status_display', function ($row) {
                $colors = [
                    'ready' => 'success',
                    'proses' => 'warning',
                    'selesai' => 'primary',
                    'batal' => 'danger'
                ];
                $color = $colors[$row->status] ?? 'secondary';
                return '<span class="badge badge-light-' . $color . '">' . ucfirst($row->status) . '</span>';
            })

            ->addColumn('action', function ($row) {
                $btn = '<button class="btn btn-sm btn-primary edit me-1" data-id="' . $row->id . '">Edit</button>';
                $btn .= '<button class="btn btn-sm btn-danger delete" data-id="' . $row->id . '">Hapus</button>';
                return $btn;
            })

            ->rawColumns(['status_display', 'action']);
    }

    public function query(ListJoki $model): QueryBuilder
    {
        // DIHAPUS: relasi 'kategoriJoki'
        return $model->with(['game'])->newQuery();
    }

    public function html()
    {
        return $this->builder()
            ->setTableId('list-joki-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(1);
    }

    protected function getColumns()
    {
        return [
            ['data' => 'DT_RowIndex', 'title' => 'No'],
            ['data' => 'game', 'name' => 'game.name', 'title' => 'Game'],
            // DIHAPUS: kolom kategori
            ['data' => 'judul', 'title' => 'Judul Layanan'],
            ['data' => 'harga_format', 'name' => 'harga', 'title' => 'Harga'],
            ['data' => 'estimasi_waktu', 'title' => 'Estimasi'],
            ['data' => 'status_display', 'title' => 'Status', 'orderable' => false],
            ['data' => 'action', 'title' => 'Action', 'orderable' => false, 'searchable' => false],
        ];
    }
}
