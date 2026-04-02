<?php

namespace App\DataTables;

use App\Models\MasterCharacter;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Services\DataTable;

class MasterCharacterDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()

            // NAMA GAME (RELASI)
            ->addColumn('game', function ($row) {
                return $row->game->name ?? '-';
            })

            // RARITY (Tampilan Bintang)
            ->addColumn('rarity_display', function ($row) {
                // Membuat simbol bintang berdasarkan angka rarity
                return str_repeat('⭐', $row->rarity) . ' (' . $row->rarity . ')';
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

            ->rawColumns(['status', 'action', 'rarity_display']);
    }

    public function query(MasterCharacter $model): QueryBuilder
    {
        return $model->with('game')->newQuery();
    }

    public function html()
    {
        return $this->builder()
            ->setTableId('character-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(1);
    }

    protected function getColumns()
    {
        return [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'title' => 'No'],
            ['data' => 'game', 'name' => 'game.name', 'title' => 'Game'],
            ['data' => 'name', 'name' => 'name', 'title' => 'Nama Character'],
            ['data' => 'rarity_display', 'name' => 'rarity', 'title' => 'Rarity'],
            ['data' => 'element', 'name' => 'element', 'title' => 'Element'],
            ['data' => 'status', 'name' => 'status', 'title' => 'Status', 'orderable' => false, 'searchable' => false],
            ['data' => 'action', 'name' => 'action', 'title' => 'Action', 'orderable' => false, 'searchable' => false],
        ];
    }

    protected function filename(): string
    {
        return 'MasterCharacter_' . date('YmdHis');
    }
}
