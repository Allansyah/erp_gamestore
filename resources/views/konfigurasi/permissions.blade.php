@extends('layouts.main')

@section('content')
    @include('konfigurasi.partials.feedback')
    @include('konfigurasi.partials.guide', [
        'page' => 'izin',
        'explanation' => 'Izin adalah hak untuk melakukan satu tindakan, misalnya melihat Stok Akun. Biasanya cukup gunakan Sinkronkan dari Modul agar semua izin bawaan tersedia. Tambahkan izin manual jika ada fitur khusus yang sudah mengenali kode izin tersebut. Gunakan Akses Jabatan untuk membagikan izin kepada staf.',
    ])

    <div class="row g-5 mb-7">
        @can('create konfigurasi/permissions')
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="fs-4 mb-3"><i class="fas fa-sync me-2 text-primary" aria-hidden="true"></i> Izin bawaan</h2>
                        <p class="text-gray-700">Lengkapi izin dari katalog dan berikan semua izin yang tersedia kepada Owner dan Admin.</p>
                        <form method="POST" action="{{ route('permissions.sync') }}">
                            @csrf
                            <button class="btn btn-primary">Sinkronkan dari Modul</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="fs-4 mb-4"><i class="fas fa-plus me-2 text-primary" aria-hidden="true"></i> Tambah manual</h2>
                        <form method="POST" action="{{ route('permissions.store') }}" class="row g-3 align-items-end">
                            @csrf
                            <div class="col-sm-4">
                                <label class="form-label" for="permission-action">Tindakan</label>
                                <select class="form-select" id="permission-action" name="action">
                                    @foreach (\Illuminate\Support\Arr::except(\App\Support\AccessCatalog::ACTIONS, ['manage']) as $action => $label)
                                        <option value="{{ $action }}" @selected(old('action') === $action)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm">
                                <label class="form-label" for="permission-path">Path modul</label>
                                <input class="form-control" id="permission-path" name="path" value="{{ old('path') }}" placeholder="contoh/fitur" pattern="[a-z0-9\-]+(/[a-z0-9\-]+)*" maxlength="245" required>
                            </div>
                            <div class="col-auto"><button class="btn btn-light-primary">Tambahkan</button></div>
                        </form>
                    </div>
                </div>
            </div>
        @endcan
    </div>

    <div class="card">
        <div class="card-header align-items-center">
            <h2 class="card-title fs-4">Daftar izin</h2>
            <span class="badge badge-light-primary">{{ $permissions->sum(fn ($group) => $group->count()) }} izin</span>
        </div>
        <div class="card-body">
            @forelse ($permissions as $key => $entries)
                <details class="border-bottom py-4">
                    <summary class="fw-semibold text-gray-800">
                        {{ $catalog[$key]['label'] ?? ($key ?: 'Izin tanpa modul') }}
                        <span class="text-muted small ms-2">{{ $key }}</span>
                        <span class="badge badge-light ms-2">{{ $entries->count() }}</span>
                    </summary>
                    <div class="table-responsive mt-3">
                        <table class="table align-middle table-row-dashed mb-0">
                            <thead><tr class="text-muted"><th scope="col">Tindakan</th><th scope="col">Kode izin</th><th scope="col">Kelola</th></tr></thead>
                            <tbody>
                                @foreach ($entries as $permission)
                                    <tr>
                                        <th scope="row">{{ \App\Support\AccessCatalog::describe($permission->name)['action'] }}</th>
                                        <td><code class="text-gray-700">{{ $permission->name }}</code></td>
                                        <td>
                                            @if ($protected->contains($permission->name))
                                                <span class="badge badge-light"><i class="fas fa-lock me-1" aria-hidden="true"></i> {{ $catalogPermissions->contains($permission->name) ? 'Izin bawaan' : 'Dipakai menu' }}</span>
                                            @else
                                                @can('delete konfigurasi/permissions')
                                                    <form method="POST" action="{{ route('permissions.destroy', $permission) }}"
                                                        data-access-confirm="Hapus izin {{ $permission->name }} dari seluruh jabatan?" data-confirm-label="Hapus izin">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="btn btn-sm btn-light-danger">Hapus</button>
                                                    </form>
                                                @endcan
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @empty
                <p class="text-muted mb-0">Belum ada izin. Gunakan Sinkronkan dari Modul untuk memulai.</p>
            @endforelse
        </div>
    </div>
    @include('konfigurasi.partials.confirm')
@endsection
