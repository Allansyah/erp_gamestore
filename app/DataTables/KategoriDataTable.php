<?php

namespace App\DataTables;

use App\Models\KategoriProduk;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Gate;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Editor\Editor;
use Yajra\DataTables\Html\Editor\Fields;
use Yajra\DataTables\Services\DataTable;

class KategoriDataTable extends DataTable
{
    /**
     * Build the DataTable class.             
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()

            ->addColumn('status', function ($row) {

                if ($row->is_active == 1) {
                    $status = '<span class="badge py-3 px-4 fs-7 badge-light-success">Aktif</span>';
                } else {
                    $status = '<span class="badge py-3 px-4 fs-7 badge-light-danger">Non Aktif</span>';
                }

                return $status;
            })
            ->addColumn('action', function ($row) {
                // Code to create the anchor tag (unchanged)
                $action = '';
                if (Gate::allows('update master/kategori-produk')) {
                    $action = '<button class="btn btn-icon btn-center btn-active-light-primary btn-sm edit" data-id="' . $row->id . '" data-name="' . $row->name . '" data-jenis="edit" title="Edit" ><i class="fas fa-pencil text-primary" style="color: white"></i></button>';
                }

                if (Gate::allows('delete master/kategori-produk')) {
                    $action .= ' <button class="btn btn-icon btn-center btn-active-light-danger btn-sm delete" data-id="' . $row->id . '" data-name="' . $row->name . '" data-jenis="delete" title="Edit" title="Delete" ><i class="fas fa-trash-can text-danger" style="color: white"></i></button>';
                }
                return $action;
            })
            ->rawColumns(['action', 'status'])
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(KategoriProduk $model): QueryBuilder
    {
        return $model->newQuery();
    }

    /**
     * Optional method if you want to use the html builder.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('kategori-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            //->dom('Bfrtip')
            ->orderBy(1)
            ->selectStyleSingle()
            ->buttons([
                Button::make('excel'),
                Button::make('csv'),
                Button::make('pdf'),
                Button::make('print'),
                Button::make('reset'),
                Button::make('reload')
            ]);
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        return [
            Column::computed('action')
                ->exportable(false)
                ->printable(false)
                ->width(60)
                ->addClass('text-center'),
            Column::make('id'),
            Column::make('add your columns'),
            Column::make('created_at'),
            Column::make('updated_at'),
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'Kategori_' . date('YmdHis');
    }
}
