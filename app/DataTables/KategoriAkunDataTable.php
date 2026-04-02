<?php

namespace App\DataTables;

use App\Models\KategoriAkun;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Services\DataTable;

class KategoriAkunDataTable extends DataTable
{
    /**
     * Build DataTable class.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()

            // NAMA GAME (RELASI)
            ->addColumn('game', function ($row) {
                return $row->game->name ?? '-';
            })
            ->addColumn('kode_display', function ($row) {
                return '<span class="badge badge-primary">' . $row->kode_kategori . '</span>';
            })

            // STATUS
            ->addColumn('status', function ($row) {
                return $row->is_active
                    ? '<span class="badge badge-light-success">Aktif</span>'
                    : '<span class="badge badge-light-danger">Non Aktif</span>';
            })

            // ACTION
            ->addColumn('action', function ($row) {
                return '
                    <button class="btn btn-sm btn-primary edit" data-id="' . $row->id . '">Edit</button>
                    <button class="btn btn-sm btn-danger delete" data-id="' . $row->id . '">Delete</button>
                ';
            })

            ->rawColumns(['kode_display', 'status', 'action']);
    }

    /**
     * Get query source of dataTable.
     */
    public function query(KategoriAkun $model): QueryBuilder
    {
        return $model->with('game')->newQuery();
    }

    /**
     * Optional method if you want to use html builder.
     */
    public function html()
    {
        return $this->builder()
            ->setTableId('kategori-akun-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(1);
    }

    /**
     * Get columns.
     */
    protected function getColumns()
    {
        return [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'title' => 'No'],
            ['data' => 'game', 'name' => 'game.name', 'title' => 'Game'],
            ['data' => 'nama_tipe', 'name' => 'nama_tipe', 'title' => 'Nama Tipe'],
            ['data' => 'kode_display', 'name' => 'kode_kategori', 'title' => 'Kode', 'orderable' => false],
            ['data' => 'deskripsi', 'name' => 'deskripsi', 'title' => 'Deskripsi'],
            ['data' => 'status', 'name' => 'status', 'title' => 'Status', 'orderable' => false, 'searchable' => false],
            ['data' => 'action', 'name' => 'action', 'title' => 'Action', 'orderable' => false, 'searchable' => false],
        ];
    }

    /**
     * Filename for export.
     */
    protected function filename(): string
    {
        return 'KategoriAkun_' . date('YmdHis');
    }
}
