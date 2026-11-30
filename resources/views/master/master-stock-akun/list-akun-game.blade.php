@extends('layouts.main')

@push('css')
    <link href="{{ asset('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
    <style>
        #stock-filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(112px, 1fr)); gap: .75rem; }
        #stock-filters label { min-width: 0; }
        #akun-game-table tbody td { vertical-align: middle; }
        #akun-game-table th { white-space: nowrap; }
        #stock-image { width: 100px; height: 100px; object-fit: cover; }
        @media (min-width: 992px) { .stock-filter-toggle { display: none; } }
    </style>
@endpush

@section('btnTambah')
    @can('create jual/my-account')
        <div class="d-flex flex-wrap gap-2 justify-content-end">
            <div class="btn-group">
                <a class="btn btn-sm btn-light-primary" href="{{ route('stock.import.index') }}">Impor Excel</a>
                <button type="button" class="btn btn-sm btn-light-primary dropdown-toggle dropdown-toggle-split"
                    data-bs-toggle="dropdown" aria-label="Opsi impor"></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('stock.import.template') }}">Unduh Template</a></li>
                </ul>
            </div>
            <button type="button" class="btn btn-sm btn-primary" id="stock-add"><i class="fas fa-plus me-1"></i>Tambah Akun</button>
        </div>
    @endcan
@endsection

@section('content')
    @include('master.master-stock-akun.flash')
    <div id="stock-feedback" aria-live="polite"></div>
    <div class="row g-3 mb-5" aria-label="Ringkasan stok">
        @foreach ($statuses as $key => [$label, $color])
            <div class="col-6 col-md">
                <div class="card h-100">
                    <div class="card-body p-4">
                        <span class="badge badge-light-{{ $color }}">{{ $label }}</span>
                        <div class="fs-2 fw-bold mt-2" data-stock-summary="{{ $key }}">—</div>
                    </div>
                </div>
            </div>
        @endforeach
        <div class="col-12 col-md">
            <div class="card h-100">
                <div class="card-body p-4">
                    <div class="text-muted fw-semibold">Nilai stok siap</div>
                    <div class="fs-4 fw-bold mt-2" data-stock-summary="ready_value">—</div>
                    <small class="text-muted">Total harga jual</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body px-4 px-lg-6 py-5">
            <details id="stock-filter-panel" open>
                <summary class="stock-filter-toggle fw-semibold mb-3">Filter & pencarian</summary>
                <form id="stock-filters" class="mb-5 align-items-end">
                    <label class="fw-semibold">Kode / judul
                        <input id="stock-search" type="search" class="form-control form-control-sm mt-1" placeholder="Cari stok">
                    </label>
                    <label class="fw-semibold">Game
                        <select name="game_id" class="form-select form-select-sm mt-1"><option value="">Semua</option>
                            @foreach ($games as $game)
                                <option value="{{ $game->id }}">{{ $game->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="fw-semibold">Server
                        <select name="server_id" class="form-select form-select-sm mt-1"><option value="">Semua</option>
                            @foreach ($servers as $server)
                                <option value="{{ $server->id }}" data-game="{{ $server->kategori_game_id }}">{{ $server->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="fw-semibold">Status
                        <select name="status" class="form-select form-select-sm mt-1"><option value="">Semua</option>
                            @foreach ($statuses as $key => [$label, $color])
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="fw-semibold">Katalog
                        <select name="is_active" class="form-select form-select-sm mt-1">
                            <option value="">Semua</option><option value="1">Tampil</option><option value="0">Sembunyi</option>
                        </select>
                    </label>
                    <label class="fw-semibold">Harga min. (Rp)
                        <input type="number" name="harga_min" min="0" step="1" class="form-control form-control-sm mt-1">
                    </label>
                    <label class="fw-semibold">Harga maks. (Rp)
                        <input type="number" name="harga_max" min="0" step="1" class="form-control form-control-sm mt-1">
                    </label>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-light-primary px-3" type="submit">Terapkan</button>
                        <button class="btn btn-sm btn-light px-3" type="reset">Reset</button>
                    </div>
                </form>
            </details>
            <div class="table-responsive">
                <table id="akun-game-table" class="table align-middle table-row-dashed gy-3 w-100">
                    <thead class="text-muted"><tr>
                        <th>Foto</th><th>Kode</th><th>Judul</th><th>Game</th><th>Harga jual</th>
                        <th>Laba / margin</th><th>Status</th><th>Lokasi penyimpanan</th><th>Aksi</th>
                    </tr></thead>
                </table>
            </div>
        </div>
    </div>

    @include('master.master-stock-akun.form')
@endsection

@push('js')
    <script src="{{ asset('assets/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/datatables/dataTables.bootstrap5.min.js') }}"></script>
    @include('master.master-stock-akun.stock-script')
@endpush
