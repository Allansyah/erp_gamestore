<?php

namespace App\DataTables;

use App\Models\Produk;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;
use Picqer\Barcode\BarcodeGeneratorPNG;

class ProdukDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {

        $query = Produk::query()
            ->join('kategori_produk', 'kategori_produk.id', '=', 'produk.kategori_id', 'LEFT')
            ->select([
                'kategori_produk.name as kategori',
                'produk.name',
                'barcode',
                'quantity',
                'price',
                'produk.id',
                'produk.is_active',
                'image'
            ]);

        return (new EloquentDataTable($query))

            ->addColumn('status', function ($row) {

                if ( $row->is_active == 1){
                    $status = '<span class="badge py-3 px-4 fs-7 badge-light-success">Aktif</span>';
                }else{
                    $status = '<span class="badge py-3 px-4 fs-7 badge-light-danger">Non Aktif</span>';
                }

                return $status;
            })
            ->editColumn('price', function ($row) {
                return   'Rp '. number_format($row->price, 0, ',', '.');
            })

            ->editColumn('quantity', function ($row) {

                if ($row->quantity <= 10){
                    $quantity = '<span class="badge py-3 px-4 fs-7 badge-light-danger">'.$row->quantity.'</span>';
                }elseif ($row->quantity <= 20){
                    $quantity = '<span class="badge py-3 px-4 fs-7 badge-light-warning">'.$row->quantity.'</span>';
                }else{
                    $quantity = '<span class="badge py-3 px-4 fs-7 badge-light-success">'.$row->quantity.'</span>';
                }
                return $quantity;
            })

            ->addColumn('action', function ($row) {
                // Code to create the anchor tag (unchanged)
                $action = '';
                if (Gate::allows('update master/produk')) {
                    $action = '<button class="btn btn-icon btn-center btn-active-light-primary btn-sm edit" data-id="' . $row->id . '" data-name="' . $row->name . '" data-jenis="edit" title="Edit" ><i class="fas fa-pencil text-primary" style="color: white"></i></button>';
                }

                if (Gate::allows('delete master/produk')) {
                    $action .= ' <button class="btn btn-icon btn-center btn-active-light-danger btn-sm delete" data-id="' . $row->id . '" data-name="' . $row->name . '" data-jenis="delete" title="Edit" title="Delete" ><i class="fas fa-trash-can text-danger" style="color: white"></i></button>';
                }
                return $action;
            })

            ->editColumn('image', function ($product) {

                $image = '<img src="'.url('/assets/media/svg/files/blank-image.svg').'" alt="Image" style="width: 50px; height: 50px;"/>';
                if ($product->image != NULL){
                    $url = Storage::url('uploads/produk/'.$product->image);
                    $image = '<img src="'.$url.'" alt="Image" style="width: 50px; height: 50px;"/>';
                }

                return $image;
            })

            ->addColumn('title', function ($row) {
                // Code to create the anchor tag (unchanged)
                $title = '';
                $title = $row->name . '<br>' . '<span class="text-gray-600 fs-7 ">' .$row->kategori . '</span>';

                return $title;
            })

            ->editColumn('barcode', function ($row) {
                if (!empty($row->barcode)) {
                    $generator = new BarcodeGeneratorPNG();
                    $barcode = base64_encode($generator->getBarcode($row->barcode, $generator::TYPE_CODE_128)) ;

                    return '<img src="data:image/png;base64,' . $barcode . '" style="width: 120px; height: 50px;" /><br><p class="text-left fs-9">'.$row->barcode.'</p>';
                }
                return '-';
            })
            ->rawColumns(['action', 'image','title','status','quantity','barcode'])
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     */
    public function query(Produk $model): QueryBuilder
    {
        return $model->newQuery();
    }

    /**
     * Optional method if you want to use the html builder.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
                    ->setTableId('produk-table')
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
        return 'Produk_' . date('YmdHis');
    }
}
