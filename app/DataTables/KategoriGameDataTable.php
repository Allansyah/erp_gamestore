<?php

namespace App\DataTables;

use App\Models\KategoriGame;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Services\DataTable;

class KategoriGameDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->addColumn('image', function ($row) {
                return '<img src="' . $row->image_url . '" class="img-thumbnail" width="50" height="50" style="object-fit: cover;">';
            })
            ->addColumn('status', function ($row) {
                return $row->is_active
                    ? '<span class="badge badge-light-success">Aktif</span>'
                    : '<span class="badge badge-light-danger">Non Aktif</span>';
            })

            ->addColumn('action', function ($row) {
                return '
                        <button class="btn btn-sm btn-primary edit" data-id="' . $row->id . '">Edit</button>
                        <button class="btn btn-sm btn-danger delete" data-id="' . $row->id . '">Delete</button>
                    ';
            })

            ->rawColumns(['image', 'status', 'action']);
    }

    public function query(KategoriGame $model): QueryBuilder
    {
        return $model->newQuery();
    }
}
