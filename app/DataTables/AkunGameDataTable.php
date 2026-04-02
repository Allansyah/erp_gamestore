<?php

namespace App\DataTables;

use App\Models\AkunGame;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Services\DataTable;
use Illuminate\Support\Str; // Penting untuk memotong teks

class AkunGameDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->addColumn('unique_code_display', function ($row) {
                return '<span class="badge badge-dark font-mono">' . e($row->unique_code) . '</span>';
            })
            ->addColumn('profile', fn($row) => $row->simpan->name ?? '-')
            ->addColumn('game', fn($row) => $row->game->name ?? '-')
            ->addColumn('tipe_akun', fn($row) => $row->kategoriAkun->nama_tipe ?? '-')
            ->addColumn('server_name', fn($row) => $row->server->name ?? '-')

            // Gabungkan nama character
            ->addColumn('characters_list', function ($row) {
                if ($row->characters->isEmpty()) return '-';
                return $row->characters->map(function ($char) {
                    return $char->name . ' (' . $char->rarity . '★)';
                })->join(', ');
            })

            ->addColumn('rate', function ($row) {
                return $row->is_rated
                    ? '<span class="badge badge-primary">ON</span>'
                    : '<span class="badge badge-secondary">OFF</span>';
            })
            ->addColumn('harga_beli_format', function ($row) {
                return 'Rp ' . number_format($row->harga_beli, 0, ',', '.');
            })
            ->addColumn('harga_jual_format', function ($row) {
                return 'Rp ' . number_format($row->harga_jual, 0, ',', '.');
            })

            ->addColumn('status_display', function ($row) {
                $badgeClass = $row->status === 'ready' ? 'success' : ($row->status === 'sold' ? 'danger' : 'warning');
                return '<span class="badge badge-light-' . $badgeClass . '">' . ucfirst($row->status) . '</span>';
            })


            // --- KOLOM BARU ---
            ->addColumn('email_display', fn($row) => $row->email ?? '-')
            ->addColumn('password_display', fn($row) => $row->password ?? '-')
            ->addColumn('email_password_display', fn($row) => $row->email_password ?? '-')
            ->addColumn('level_display', fn($row) => $row->level ?? '-')
            ->addColumn('gender_display', fn($row) => ucfirst($row->gender ?? '-'))
            ->addColumn('tanggal_beli_display', fn($row) => $row->tanggal_beli ? date('d-m-Y', strtotime($row->tanggal_beli)) : '-')

            // Deskripsi & Catatan (Dibatasi 30 karakter)
            ->addColumn('deskripsi_display', function ($row) {
                if (!$row->deskripsi) return '-';
                // Tampil singkat, tapi ada title saat hover
                return '<span title="' . e($row->deskripsi) . '">' . Str::limit($row->deskripsi, 30) . '</span>';
            })
            ->addColumn('catatan_display', function ($row) {
                if (!$row->catatan) return '-';
                return '<span title="' . e($row->catatan) . '">' . Str::limit($row->catatan, 30) . '</span>';
            })

            ->addColumn('action', function ($row) {
                $btn = '<button class="btn btn-sm btn-primary edit me-1" data-id="' . $row->id . '">Edit</button>';
                if ($row->status === 'ready') {
                    $btn .= '<button class="btn btn-sm btn-warning sold me-1" data-id="' . $row->id . '">Terjual</button>';
                }
                $btn .= '<button class="btn btn-sm btn-danger delete" data-id="' . $row->id . '">Hapus</button>';
                return $btn;
            })

            ->rawColumns(['status_display', 'rate', 'action', 'deskripsi_display', 'catatan_display', 'unique_code_display']);
    }

    public function query(AkunGame $model): QueryBuilder
    {
        return $model->with(['game', 'kategoriAkun', 'server', 'simpan', 'characters'])->newQuery();
    }

    public function html()
    {
        return $this->builder()
            ->setTableId('akun-game-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(1)
            // Tambahkan opsi scrollX untuk scroll horizontal
            ->parameters([
                'scrollX' => true,
                'responsive' => false // Nonaktifkan responsive agar scrollX bekerja optimal
            ]);
    }

    protected function getColumns()
    {
        return [
            ['data' => 'DT_RowIndex', 'title' => 'No', 'className' => 'text-center'],
            ['data' => 'unique_code_display', 'title' => 'Kode Akun', 'orderable' => false, 'searchable' => true], // Baris baru

            ['data' => 'game', 'name' => 'game.name', 'title' => 'Game'],
            ['data' => 'tipe_akun', 'name' => 'kategoriAkun.nama_tipe', 'title' => 'Tipe Akun'],
            ['data' => 'server_name', 'name' => 'server.name', 'title' => 'Server'],
            ['data' => 'characters_list', 'name' => 'characters.name', 'title' => 'Characters', 'orderable' => false],
            ['data' => 'profile', 'name' => 'simpan.name', 'title' => 'Profile'],

            // Kolom Login
            ['data' => 'email_display', 'name' => 'email', 'title' => 'Email'],
            ['data' => 'password_display', 'name' => 'password', 'title' => 'Pass Akun'],
            ['data' => 'email_password_display', 'name' => 'email_password', 'title' => 'Pass Email'],
            ['data' => 'level_display', 'name' => 'level', 'title' => 'Level'],
            ['data' => 'gender_display', 'name' => 'gender', 'title' => 'Gender'],

            // Kolom Harga & Tanggal
            ['data' => 'harga_beli_format', 'name' => 'harga_beli', 'title' => 'Harga Beli'],
            ['data' => 'harga_jual_format', 'name' => 'harga_jual', 'title' => 'Harga Jual'],
            ['data' => 'tanggal_beli_display', 'name' => 'tanggal_beli', 'title' => 'Tgl Beli'],

            // Kolom Status & Info
            ['data' => 'status_display', 'title' => 'Status', 'orderable' => false],
            ['data' => 'rate', 'title' => 'Rate', 'orderable' => false],
            ['data' => 'deskripsi_display', 'name' => 'deskripsi', 'title' => 'Deskripsi'],
            ['data' => 'catatan_display', 'name' => 'catatan', 'title' => 'Catatan'],

            ['data' => 'action', 'title' => 'Action', 'orderable' => false, 'searchable' => false, 'className' => 'text-center'],
        ];
    }

    protected function filename(): string
    {
        return 'AkunGame_' . date('YmdHis');
    }
}
