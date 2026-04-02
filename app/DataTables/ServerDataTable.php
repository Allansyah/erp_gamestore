<?php

namespace App\DataTables;

use App\Models\ServerGame;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Services\DataTable;

class ServerDataTable extends DataTable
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
                // Mengakses relasi kategoriGame yang sudah kita buat di model
                return $row->kategoriGame->name ?? '-';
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

            ->rawColumns(['status', 'action']);
    }

    /**
     * Get query source of dataTable.
     */
    public function query(ServerGame $model): QueryBuilder
    {
        // Eager load relasi 'kategoriGame' untuk efisiensi query
        return $model->with('kategoriGame')->newQuery();
    }

    /**
     * Optional method if you want to use html builder.
     */
    public function html()
    {
        return $this->builder()
            ->setTableId('server-table')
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
            ['data' => 'game', 'name' => 'kategoriGame.name', 'title' => 'Game'], // name digunakan untuk sorting/search kolom relasi
            ['data' => 'name', 'name' => 'name', 'title' => 'Nama Server'],
            ['data' => 'code', 'name' => 'code', 'title' => 'Code'],
            ['data' => 'status', 'name' => 'status', 'title' => 'Status', 'orderable' => false, 'searchable' => false],
            ['data' => 'action', 'name' => 'action', 'title' => 'Action', 'orderable' => false, 'searchable' => false],
        ];
    }

    /**
     * Filename for export.
     */
    protected function filename(): string
    {
        return 'ServerGame_' . date('YmdHis');
    }
}