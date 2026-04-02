<?php

namespace App\DataTables;

use App\Models\MasterSimpan;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Services\DataTable;

class MasterSimpanDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()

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

    public function query(MasterSimpan $model): QueryBuilder
    {
        return $model->newQuery();
    }

    public function html()
    {
        return $this->builder()
            ->setTableId('simpan-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(1);
    }

    protected function getColumns()
    {
        return [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'title' => 'No'],
            ['data' => 'name', 'name' => 'name', 'title' => 'Nama Profil'],
            ['data' => 'code', 'name' => 'code', 'title' => 'Kode'],
            ['data' => 'description', 'name' => 'description', 'title' => 'Deskripsi'],
            ['data' => 'status', 'name' => 'status', 'title' => 'Status', 'orderable' => false, 'searchable' => false],
            ['data' => 'action', 'name' => 'action', 'title' => 'Action', 'orderable' => false, 'searchable' => false],
        ];
    }

    protected function filename(): string
    {
        return 'MasterSimpan_' . date('YmdHis');
    }
}
