<?php

namespace App\DataTables;

use App\Models\AkunGame;
use App\Services\Stock\StockAccounts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Services\DataTable;

class AkunGameDataTable extends DataTable
{
    public function ajax(): JsonResponse
    {
        $request = $this->request();
        $columns = [
            ['data' => 'image_display'],
            ['data' => 'unique_code', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'judul_display', 'name' => 'judul', 'searchable' => 'true', 'orderable' => 'true'],
            ['data' => 'game_name'],
            ['data' => 'harga_jual_format', 'name' => 'harga_jual', 'orderable' => 'true'],
            ['data' => 'profit_display'],
            ['data' => 'status_display'],
            ['data' => 'location'],
            ['data' => 'action'],
        ];
        $sort = $request->integer('order.0.column', 1);
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $search = $request->input('search.value');

        $request->merge([
            'columns' => array_map(fn ($column) => $column + ['searchable' => 'false', 'orderable' => 'false'], $columns),
            'order' => [['column' => isset($columns[$sort]['orderable']) ? $sort : 1, 'dir' => $direction]],
            'search' => ['value' => is_string($search) ? Str::limit(trim($search), 255, '') : ''],
            'start' => max(0, $request->integer('start')),
            'length' => min(50, max(1, $request->integer('length', 15))),
            'draw' => $request->integer('draw'),
        ]);

        return parent::ajax();
    }

    public function dataTable(Builder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addColumn('image_display', fn (AkunGame $row) => $row->image_url
                ? '<img src="'.e($row->image_url).'" class="rounded object-fit-cover" width="44" height="44" loading="lazy" alt="">'
                : '<span class="text-muted">—</span>')
            ->addColumn('judul_display', fn (AkunGame $row) => Str::limit($row->judul ?? '—', 60))
            ->addColumn('game_name', fn (AkunGame $row) => $row->game?->name ?? '—')
            ->addColumn('harga_jual_format', fn (AkunGame $row) => 'Rp '.number_format($row->harga_jual, 0, ',', '.'))
            ->addColumn('profit_display', function (AkunGame $row) {
                $color = $row->stockProfit() < 0 ? 'text-danger' : 'text-success';
                $margin = $row->stockMargin();
                $label = 'Rp '.number_format($row->stockProfit(), 0, ',', '.');
                $percent = $margin === null ? '—' : number_format($margin, 1, ',', '.').'%';

                return '<span class="'.$color.' fw-semibold">'.$label.'</span><small class="d-block '.$color.'">'.$percent.'</small>';
            })
            ->addColumn('status_display', function (AkunGame $row) {
                [$label, $color] = StockAccounts::STATUSES[$row->stockStatus()];
                $visibility = $row->is_active ? 'Tampil' : 'Sembunyi';

                return '<span class="badge badge-light-'.$color.'">'.$label.'</span><small class="d-block text-muted mt-1">'.$visibility.'</small>';
            })
            ->addColumn('location', fn (AkunGame $row) => $row->simpan?->name ?? '—')
            ->addColumn('action', fn (AkunGame $row) => view('master.master-stock-akun.actions', ['akun' => $row])->render())
            ->with('summary', fn () => $this->summary())
            ->only(['image_display', 'unique_code', 'judul_display', 'game_name', 'harga_jual_format', 'profit_display',
                'status_display', 'location', 'action'])
            ->rawColumns(['image_display', 'profit_display', 'status_display', 'action']);
    }

    public function query(AkunGame $model): Builder
    {
        $request = request();
        $query = $model->newQuery()->select([
            'id', 'game_id', 'server_id', 'simpan_id', 'judul', 'unique_code', 'image',
            'status', 'quarantined_at', 'is_active', 'harga_beli', 'harga_jual',
        ])->with(['game:id,name', 'simpan:id,name']);

        foreach (['game_id', 'server_id', 'is_active'] as $field) {
            $value = filter_var($request->input($field), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
            if ($request->filled($field) && $value !== null) {
                $query->where($field, $value);
            }
        }

        $status = $request->input('status');
        if ($status === 'quarantine') {
            $query->whereNotNull('quarantined_at');
        } elseif (in_array($status, ['ready', 'pending', 'sold'], true)) {
            $query->where('status', $status)->whereNull('quarantined_at');
        }

        foreach (['harga_min' => '>=', 'harga_max' => '<='] as $field => $operator) {
            $price = filter_var($request->input($field), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
            if ($price !== null && $request->filled($field)) {
                $query->where('harga_jual', $operator, $price);
            }
        }

        return $query;
    }

    private function summary(): array
    {
        $summary = AkunGame::query()->selectRaw("
            COUNT(CASE WHEN status = 'ready' AND quarantined_at IS NULL THEN 1 END) AS ready,
            COUNT(CASE WHEN status = 'pending' AND quarantined_at IS NULL THEN 1 END) AS pending,
            COUNT(CASE WHEN status = 'sold' AND quarantined_at IS NULL THEN 1 END) AS sold,
            COUNT(quarantined_at) AS quarantine,
            COALESCE(SUM(CASE WHEN status = 'ready' AND quarantined_at IS NULL THEN harga_jual END), 0) AS ready_value
        ")->toBase()->first();

        return (array) $summary;
    }
}
