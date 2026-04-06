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

            // Tambah kolom gambar
            ->addColumn('image_display', function ($row) {
                if ($row->image) {
                    return '<img src="' . $row->image_url . '" width="50" height="50" style="object-fit: cover;" class="rounded">';
                }
                return '<span class="badge badge-light-secondary">No Image</span>';
            })

            ->addColumn('deskripsi_short', function ($row) {
                return strlen($row->deskripsi) > 50 ? substr($row->deskripsi, 0, 50) . '...' : $row->deskripsi;
            })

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

            ->rawColumns(['image_display', 'status_display', 'action', 'deskripsi_short']);
    }

    public function query(ListJoki $model): QueryBuilder
    {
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
            ['data' => 'DT_RowIndex', 'title' => 'No', 'width' => '5%'],
            ['data' => 'image_display', 'title' => 'Gambar', 'orderable' => false, 'searchable' => false, 'width' => '8%'],
            ['data' => 'game', 'name' => 'game.name', 'title' => 'Game', 'width' => '10%'],
            ['data' => 'judul', 'title' => 'Judul Layanan', 'width' => '15%'],
            ['data' => 'deskripsi_short', 'title' => 'Deskripsi', 'width' => '20%'],
            ['data' => 'harga_format', 'name' => 'harga', 'title' => 'Harga', 'width' => '12%'],
            ['data' => 'estimasi_waktu', 'title' => 'Estimasi', 'width' => '10%'],
            ['data' => 'status_display', 'title' => 'Status', 'orderable' => false, 'width' => '8%'],
            ['data' => 'action', 'title' => 'Action', 'orderable' => false, 'searchable' => false, 'width' => '12%'],
        ];
    }
}
