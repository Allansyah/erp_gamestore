@extends('layouts.main')

@section('content')
    @include('konfigurasi.partials.feedback')
    @include('konfigurasi.partials.guide', [
        'page' => 'akses jabatan',
        'explanation' => 'Jabatan menentukan apa yang boleh dilakukan staf. Misalnya, centang Lihat pada Stok Akun agar staf bisa membuka daftar stok. Tambahkan Ubah agar staf juga dapat mengedit stok. Saat Lihat dicabut, tindakan lain pada modul yang sama ikut dicabut.',
    ])

    <div class="card mb-5">
        <div class="card-body d-flex gap-5 flex-wrap align-items-end justify-content-between">
            <form class="d-flex gap-3 align-items-end" method="GET" action="{{ route('akses-role.index') }}">
                <div>
                    <label for="access-role" class="form-label">Pilih jabatan</label>
                    <select id="access-role" name="role" class="form-select">
                        @foreach ($roles as $option)
                            <option value="{{ $option->id }}" @selected($role?->is($option))>{{ \App\Models\User::roleLabel($option->name) }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-light-primary">Buka</button>
            </form>
            @if ($role)
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="badge badge-light-info">{{ $role->users_count }} pengguna</span>
                    <span class="badge badge-light-primary">{{ count($selected) }} izin tersimpan</span>
                    @if ($locked)<span class="badge badge-light-warning"><i class="fas fa-lock me-1" aria-hidden="true"></i> Akses penuh dilindungi</span>@endif
                </div>
            @endif
        </div>
    </div>

    @if ($role)
        @php($actions = \App\Support\AccessCatalog::ACTIONS)
        <form id="access-matrix" method="POST" action="{{ route('akses-role.update', $role) }}" data-preview="{{ route('akses-role.preview', $role) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="preview" value="">
            <div class="d-flex flex-wrap gap-3 justify-content-between align-items-end mb-5">
                <div>
                    <label class="form-label" for="module-search">Cari modul</label>
                    <input class="form-control" type="search" id="module-search" placeholder="Misalnya Stok Akun">
                </div>
                @if ($editable)
                    <button class="btn btn-primary" type="submit"><i class="fas fa-save me-1" aria-hidden="true"></i> Simpan</button>
                @endif
            </div>
            <p id="access-no-results" class="alert alert-light" hidden>Tidak ada modul yang cocok.</p>
            <p id="access-notice" class="alert alert-warning" role="status" hidden></p>
            @foreach ($groups as $group => $modules)
                <section class="card mb-5" data-access-group>
                    <div class="card-header align-items-center">
                        <h2 class="card-title fs-4">{{ $group }}</h2>
                        @if ($editable)
                            <label class="form-check form-check-sm form-check-custom">
                                <input class="form-check-input me-2" type="checkbox" data-toggle-group>
                                <span>Semua <span class="visually-hidden">{{ $group }}</span></span>
                            </label>
                        @endif
                    </div>
                    <div class="card-body table-responsive pt-2">
                        {{-- Semua grup memakai 4 kolom aksi yang sama & lebar tetap agar kolom rata antar kartu --}}
                        @php($groupActions = collect($actions))
                        <table class="table table-row-dashed align-middle mb-0" style="table-layout: fixed; min-width: 640px">
                            <colgroup><col>@foreach ($groupActions as $label)<col style="width: 96px">@endforeach @if ($editable)<col style="width: 96px">@endif</colgroup>
                            <thead>
                                <tr class="text-gray-700">
                                    <th scope="col">Modul</th>
                                    @foreach ($groupActions as $label)<th scope="col" class="text-center px-2">{{ $label }}</th>@endforeach
                                    @if ($editable)<th scope="col" class="text-center px-2">Semua</th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($modules as $module)
                                    <tr data-module="{{ $module['label'] }} {{ $module['key'] }} {{ $module['description'] }}">
                                        <th scope="row">
                                            <div class="fw-semibold">{{ $module['label'] }}</div>
                                            <div class="small text-muted fw-normal">{{ $module['description'] }}</div>
                                        </th>
                                        @foreach ($groupActions as $action => $label)
                                            @php($id = $permissions->get($action.' '.$module['key']))
                                            <td class="text-center px-2">
                                                @if (in_array($action, $module['actions'], true))
                                                    @if ($id || $locked)
                                                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $id }}"
                                                            data-action="{{ $action }}" aria-label="{{ $label }} {{ $module['label'] }}"
                                                            @checked($locked || in_array($id, $selected)) @disabled(! $editable)>
                                                    @else
                                                        <span class="text-muted" title="Sinkronkan izin dari katalog" aria-label="Izin belum tersedia">—</span>
                                                    @endif
                                                @else
                                                    <span class="text-gray-400" title="Tidak berlaku untuk modul ini" aria-hidden="true">·</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        @if ($editable)
                                            <td class="text-center">
                                                <input class="form-check-input" type="checkbox" data-toggle-row aria-label="Semua izin {{ $module['label'] }}">
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endforeach
        </form>
        <div class="modal fade" id="access-summary" tabindex="-1" aria-labelledby="access-summary-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-4" id="access-summary-title">Ringkasan perubahan akses</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body" data-preview-body></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Kembali</button>
                        <button type="button" class="btn btn-primary" data-save-access>Konfirmasi &amp; simpan</button>
                    </div>
                </div>
            </div>
        </div>
    @else
        <p class="alert alert-light">Buat jabatan terlebih dahulu untuk mengatur akses.</p>
    @endif
@endsection

@if ($role)
    @include('konfigurasi.partials.matrix-script')
@endif
