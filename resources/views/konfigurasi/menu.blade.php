@extends('layouts.main')

@push('css')
<style>
    #menu-tree:not(.is-dragging) [data-menu-drop] { display: none; }
    #menu-tree [data-menu-drop] { border: 1px dashed var(--bs-primary); }
</style>
@endpush

@section('content')
    @include('konfigurasi.partials.feedback')
    @include('konfigurasi.partials.guide', [
        'page' => 'menu',
        'explanation' => 'Seret pegangan untuk mengurutkan menu atau pindahkan ke area submenu induk. Anda juga bisa memakai tombol panah atau memilih induk melalui form. Menyembunyikan menu hanya menyembunyikan tautan. Gunakan Akses Jabatan untuk mencabut akses ke halaman.',
    ])

    @php($canReorder = \Illuminate\Support\Facades\Gate::allows('update konfigurasi/menu'))
    <div class="row g-5">
        <div class="col-xl-8">
            <section class="card mb-5">
                <div class="card-header align-items-center gap-3 py-3">
                    <h2 class="card-title fs-4"><i class="fas fa-list me-2 text-primary" aria-hidden="true"></i> Susunan menu</h2>
                    @if ($canReorder && $menus->isNotEmpty())
                        <button type="button" class="btn btn-sm btn-primary" id="menu-save-order" disabled>Simpan urutan</button>
                    @endif
                </div>
                <div class="card-body">
                    <p role="status" id="menu-order-status" class="small text-muted" hidden></p>
                    @if ($menus->isEmpty())
                        <p class="text-muted mb-0">Belum ada menu. Tambahkan menu lewat form di bawah.</p>
                    @else
                        <ul class="list-unstyled mb-0" id="menu-tree" data-menu-list data-parent="">
                            @if ($canReorder)
                                <li class="rounded text-primary p-2 mb-3" data-menu-drop>Letakkan sebagai menu tingkat atas</li>
                            @endif
                            @foreach ($roots as $menu)
                                @include('konfigurasi.partials.menu-node', ['menu' => $menu])
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            @can('create konfigurasi/menu')
                <section class="card">
                    <div class="card-body">
                        <h2 class="fs-4 mb-5"><i class="fas fa-plus me-2 text-primary" aria-hidden="true"></i> Tambah menu</h2>
                        @include('konfigurasi.partials.menu-fields', ['entry' => null])
                    </div>
                </section>
            @endcan
        </div>

        <aside class="col-xl-4">
            <section class="card">
                <div class="card-body">
                    <h2 class="fs-4 mb-4"><i class="fas fa-eye me-2 text-primary" aria-hidden="true"></i> Pratinjau sidebar</h2>
                    <form method="GET" action="{{ route('menu.index') }}" class="mb-5">
                        <label class="form-label" for="menu-preview-role">Lihat sebagai jabatan</label>
                        <div class="d-flex gap-2">
                            <select class="form-select" id="menu-preview-role" name="role">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" @selected($previewRole?->is($role))>{{ \App\Models\User::roleLabel($role->name) }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-light-primary">Lihat</button>
                        </div>
                    </form>
                    <ul class="list-unstyled bg-light-primary rounded p-4 mb-0" aria-label="Tautan sidebar untuk {{ $previewRole ? \App\Models\User::roleLabel($previewRole->name) : 'jabatan terpilih' }}">
                        @forelse ($preview as $menu)
                            <li class="py-2">
                                <i class="{{ $menu->icon }} me-2 text-primary" aria-hidden="true"></i><strong>{{ $menu->name }}</strong>
                                @if ($menu->subMenu->isNotEmpty())
                                    <ul class="mt-1">
                                        @foreach ($menu->subMenu as $child)<li class="py-1">{{ $child->name }}</li>@endforeach
                                    </ul>
                                @endif
                            </li>
                        @empty
                            <li class="text-muted">Belum ada menu yang tampil untuk jabatan ini.</li>
                        @endforelse
                    </ul>
                </div>
            </section>
        </aside>
    </div>

    @include('konfigurasi.partials.confirm')
    @include('konfigurasi.partials.menu-script')
@endsection
