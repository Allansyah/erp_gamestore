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

            // KOLOM GAMBAR - TAMBAHKAN INI
            ->addColumn('image_display', function ($row) {
                if ($row->image_url) {
                    return '<img src="' . $row->image_url . '" class="img-thumbnail" width="50" height="50" style="object-fit: cover; border-radius: 8px;">';
                }
                return '<span class="text-muted">-</span>';
            })
            ->addColumn('judul_display', function ($row) {
                return $row->judul ? '<span title="' . e($row->judul) . '">' . Str::limit($row->judul, 50) . '</span>' : '-';
            })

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

            // PASTIKAN 'image_display' MASUK DALAM rawColumns
            ->rawColumns(['image_display', 'judul_display', 'status_display', 'rate', 'action', 'deskripsi_display', 'catatan_display', 'unique_code_display']);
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
            ->parameters([
                'scrollX' => true,
                'responsive' => false,
                'pageLength' => 10,
                'lengthMenu' => [[10, 25, 50, -1], [10, 25, 50, "All"]]
            ]);
    }

    protected function getColumns()
    {
        return [
            ['data' => 'DT_RowIndex', 'title' => 'No', 'className' => 'text-center', 'width' => '50'],
            ['data' => 'image_display', 'title' => 'Gambar', 'orderable' => false, 'searchable' => false, 'width' => '80'], // TAMBAHKAN INI
            ['data' => 'judul_display', 'title' => 'Judul', 'orderable' => true, 'searchable' => true, 'width' => '200'],
            ['data' => 'unique_code_display', 'title' => 'Kode Akun', 'orderable' => false, 'searchable' => true, 'width' => '150'],
            ['data' => 'profile', 'name' => 'simpan.name', 'title' => 'Profile', 'width' => '120'],
            ['data' => 'game', 'name' => 'game.name', 'title' => 'Game', 'width' => '100'],
            ['data' => 'tipe_akun', 'name' => 'kategoriAkun.nama_tipe', 'title' => 'Tipe Akun', 'width' => '100'],
            ['data' => 'server_name', 'name' => 'server.name', 'title' => 'Server', 'width' => '100'],
            ['data' => 'characters_list', 'name' => 'characters.name', 'title' => 'Characters', 'orderable' => false, 'width' => '200'],
            ['data' => 'rate', 'title' => 'Rate', 'orderable' => false, 'width' => '60'],
            ['data' => 'email_display', 'name' => 'email', 'title' => 'Email', 'width' => '150'],
            ['data' => 'password_display', 'name' => 'password', 'title' => 'Pass Akun', 'width' => '100'],
            ['data' => 'email_password_display', 'name' => 'email_password', 'title' => 'Pass Email', 'width' => '100'],
            ['data' => 'level_display', 'name' => 'level', 'title' => 'Level', 'width' => '80'],
            ['data' => 'gender_display', 'name' => 'gender', 'title' => 'Gender', 'width' => '80'],
            ['data' => 'harga_beli_format', 'name' => 'harga_beli', 'title' => 'Harga Beli', 'width' => '120'],
            ['data' => 'harga_jual_format', 'name' => 'harga_jual', 'title' => 'Harga Jual', 'width' => '120'],
            ['data' => 'tanggal_beli_display', 'name' => 'tanggal_beli', 'title' => 'Tgl Beli', 'width' => '100'],
            ['data' => 'status_display', 'title' => 'Status', 'orderable' => false, 'width' => '100'],
            ['data' => 'deskripsi_display', 'name' => 'deskripsi', 'title' => 'Deskripsi', 'width' => '150'],
            ['data' => 'catatan_display', 'name' => 'catatan', 'title' => 'Catatan', 'width' => '150'],
            ['data' => 'action', 'title' => 'Action', 'orderable' => false, 'searchable' => false, 'className' => 'text-center', 'width' => '150'],
        ];
    }

    protected function filename(): string
    {
        return 'AkunGame_' . date('YmdHis');
    }
}
