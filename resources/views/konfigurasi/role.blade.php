@extends('layouts.main')

@section('content')
    @include('konfigurasi.partials.feedback')
    @include('konfigurasi.partials.guide', [
        'page' => 'jabatan',
        'explanation' => 'Jabatan menentukan fitur yang bisa digunakan staf. Buat jabatan baru untuk kebutuhan khusus. Salin akses dari jabatan yang paling mirip agar pengaturan awal lebih cepat, lalu sesuaikan di Akses Jabatan.',
    ])

    <div class="row g-5 mb-7">
        @forelse ($roles as $role)
            @php
                $label = \App\Models\User::roleLabel($role->name);
                $builtIn = in_array($role->name, \App\Models\User::BUILT_IN_ROLES, true);
                $description = $role->description ?: match ($role->name) {
                    'Superuser' => 'Akses seluruh fitur dan pengelolaan akun Owner.',
                    'Administrator' => 'Akses seluruh fitur operasional dan pengaturan toko.',
                    'Joki' => 'Mengerjakan pesanan joki yang ditugaskan.',
                    'Customer' => 'Memesan layanan dan membeli akun dari toko.',
                    default => 'Deskripsi belum diisi.',
                };
                $modules = $role->permissions->map(fn ($permission) => \App\Support\AccessCatalog::describe($permission->name)['key'])->unique()->count();
            @endphp
            <div class="col-md-6 col-xl-4">
                <article class="card h-100 shadow-sm">
                    <div class="card-body d-flex flex-column gap-4">
                        <div class="d-flex align-items-start gap-3">
                            <span class="btn btn-icon btn-light-primary pe-none flex-shrink-0"><i class="fas fa-users" aria-hidden="true"></i></span>
                            <div>
                                <h2 class="fs-4 mb-1">{{ $label }}</h2>
                                @if ($builtIn)<span class="badge badge-light">Jabatan bawaan</span>@endif
                            </div>
                        </div>
                        <p class="text-gray-700 mb-0">{{ $description }}</p>
                        <div class="d-flex gap-2 flex-wrap mt-auto">
                            <span class="badge badge-light-info">{{ $role->users_count }} {{ $role->name === 'Customer' ? 'pelanggan' : 'staf' }}</span>
                            <span class="badge badge-light-primary">{{ $modules }} modul</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @can('read konfigurasi/akses-role')
                                <a class="btn btn-sm btn-primary" href="{{ route('akses-role.index', ['role' => $role->id]) }}">Atur Akses</a>
                            @endcan
                            @can('delete konfigurasi/role')
                                @if ($builtIn || $role->users_count)
                                    <span tabindex="0" title="{{ $builtIn ? 'Jabatan bawaan dilindungi' : 'Jabatan masih dipakai pengguna' }}">
                                        <button class="btn btn-sm btn-light" type="button" disabled><i class="fas fa-lock" aria-hidden="true"></i> Hapus</button>
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('role.destroy', $role) }}"
                                        data-access-confirm="Hapus jabatan {{ $label }} beserta pengaturan aksesnya?" data-confirm-label="Hapus jabatan">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-light-danger">Hapus</button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                        @can('update konfigurasi/role')
                            @unless ($builtIn)
                                <details class="border-top pt-3">
                                    <summary class="text-primary fw-semibold">Ubah nama dan deskripsi</summary>
                                    <form method="POST" action="{{ route('role.update', $role) }}" class="mt-3">
                                        @csrf
                                        @method('PATCH')
                                        <label class="form-label" for="role-name-{{ $role->id }}">Nama</label>
                                        <input id="role-name-{{ $role->id }}" name="name" class="form-control mb-3" maxlength="100" value="{{ $role->name }}" required>
                                        <label class="form-label" for="role-description-{{ $role->id }}">Deskripsi</label>
                                        <textarea id="role-description-{{ $role->id }}" name="description" class="form-control mb-3" maxlength="500" rows="2">{{ $role->description }}</textarea>
                                        <button class="btn btn-sm btn-light-primary">Simpan</button>
                                    </form>
                                </details>
                            @endunless
                        @endcan
                    </div>
                </article>
            </div>
        @empty
            <div class="col"><div class="alert alert-light">Belum ada jabatan.</div></div>
        @endforelse
    </div>

    @can('create konfigurasi/role')
        <div class="card">
            <div class="card-body">
                <h2 class="fs-4 mb-5"><i class="fas fa-plus me-2 text-primary" aria-hidden="true"></i> Buat jabatan</h2>
                <form method="POST" action="{{ route('role.store') }}" class="row g-4">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label" for="new-role-name">Nama jabatan</label>
                        <input class="form-control" id="new-role-name" name="name" required maxlength="100" value="{{ old('name') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="new-role-source">Salin akses dari</label>
                        <select class="form-select" id="new-role-source" name="copy_from">
                            <option value="">Mulai tanpa izin</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected(old('copy_from') == $role->id)>{{ \App\Models\User::roleLabel($role->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="new-role-description">Deskripsi</label>
                        <textarea class="form-control" id="new-role-description" name="description" rows="2" maxlength="500">{{ old('description') }}</textarea>
                    </div>
                    <div class="col-12"><button class="btn btn-primary">Buat jabatan</button></div>
                </form>
            </div>
        </div>
    @endcan
    @include('konfigurasi.partials.confirm')
@endsection
