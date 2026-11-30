@extends('layouts.main')

@section('content')
    @include('konfigurasi.partials.feedback')
    @include('konfigurasi.partials.guide', [
        'page' => 'staf',
        'explanation' => 'Undang staf lewat email agar mereka dapat mengatur password sendiri. Jabatan menentukan fitur yang bisa mereka buka. Menonaktifkan akun akan mengeluarkan staf dari perangkatnya. Jika penjoki masih memegang pesanan aktif, buka daftar pesanannya untuk mengalihkan tugas. Perubahan akun memerlukan konfirmasi password Anda.',
    ])

    @if (session('staff_orders'))
        <div class="alert alert-warning" role="status">
            Order joki aktif yang masih ditugaskan: {{ session('staff_orders.count') }}.
            @if (session('staff_orders.count'))
                <a href="{{ session('staff_orders.url') }}" class="alert-link">Buka daftar order untuk mengalihkan tugas</a>.
            @endif
        </div>
    @endif

    @if ($passwordConfirmed)
        <section class="card mb-5">
            <div class="card-body">
                <h2 class="fs-4 mb-4"><i class="fas fa-user-plus me-2 text-primary" aria-hidden="true"></i> Tambah Staf</h2>
                <form method="POST" action="{{ route('user.store') }}" class="row g-3 align-items-end">
                    @csrf
                    <div class="col-md">
                        <label class="form-label" for="staff-name">Nama</label>
                        <input class="form-control" id="staff-name" name="name" value="{{ old('name') }}" maxlength="255" required>
                    </div>
                    <div class="col-md">
                        <label class="form-label" for="staff-email">Email</label>
                        <input class="form-control" id="staff-email" name="email" type="email" value="{{ old('email') }}" maxlength="255" required>
                    </div>
                    <div class="col-md-auto">
                        <label class="form-label" for="staff-role">Jabatan</label>
                        <select class="form-select" id="staff-role" name="role" required>
                            <option value="">Pilih jabatan</option>
                            @foreach ($roles->where('name', '!=', 'Superuser') as $role)
                                <option value="{{ $role->name }}" @selected(old('role') === $role->name)>{{ \App\Models\User::roleLabel($role->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-auto"><button class="btn btn-primary">Kirim undangan</button></div>
                </form>
            </div>
        </section>
    @else
        <div class="alert alert-info">
            <a href="{{ route('user.confirm') }}" class="alert-link">Konfirmasi password</a> untuk menambah atau mengelola akun staf.
        </div>
    @endif

    <section class="card">
        <div class="card-body">
            <form class="row g-3 align-items-end mb-5" method="GET" action="{{ route('user.index') }}">
                <div class="col-sm-auto">
                    <label class="form-label" for="staff-role-filter">Jabatan</label>
                    <select id="staff-role-filter" name="role" class="form-select">
                        <option value="">Semua jabatan</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" @selected(request('role') === $role->name)>{{ \App\Models\User::roleLabel($role->name) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-auto">
                    <label class="form-label" for="staff-status-filter">Status</label>
                    <select id="staff-status-filter" name="status" class="form-select">
                        <option value="">Semua status</option>
                        <option value="active" @selected(request('status') === 'active')>Aktif</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-light-primary">Terapkan filter</button>
                    @if (request()->filled('role') || request()->filled('status'))
                        <a href="{{ route('user.index') }}" class="btn btn-light">Reset</a>
                    @endif
                </div>
            </form>
            <div class="table-responsive">
                <table class="table align-middle table-row-bordered gy-4">
                    <thead>
                        <tr class="fw-bold text-gray-700">
                            <th scope="col" class="min-w-125px">Nama</th>
                            <th scope="col">Email</th>
                            <th scope="col">Jabatan</th>
                            <th scope="col">Status</th>
                            <th scope="col">2FA</th>
                            <th scope="col" class="min-w-125px">Undangan</th>
                            <th scope="col" class="min-w-125px">Login terakhir</th>
                            <th scope="col" class="min-w-200px">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($staff as $member)
                            <tr>
                                <th scope="row" class="fw-semibold">{{ $member->name }}</th>
                                <td>{{ $member->email }}</td>
                                <td>
                                    @foreach ($member->roles as $role)
                                        @php($tone = match($role->name) { 'Superuser' => 'primary', 'Administrator' => 'info', 'Joki' => 'warning', default => 'secondary' })
                                        <span class="badge badge-light-{{ $tone }}">{{ \App\Models\User::roleLabel($role->name) }}</span>
                                    @endforeach
                                </td>
                                <td><span class="badge {{ $member->isActive() ? 'badge-light-success' : 'badge-light-danger' }}">{{ $member->isActive() ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td><span class="badge {{ $member->two_factor_confirmed_at ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $member->two_factor_confirmed_at ? 'Aktif' : 'Belum aktif' }}</span></td>
                                <td><span class="badge {{ $member->password ? 'badge-light-success' : 'badge-light-warning' }}">{{ $member->password ? 'Password diatur' : 'Menunggu password' }}</span></td>
                                <td class="text-nowrap">{{ $member->last_login_at?->format('d/m/Y H:i') ?? 'Belum tercatat' }}</td>
                                <td>
                                    @include('konfigurasi.partials.staff-actions')
                                    @if ($member->hasRole('Joki') && $member->active_joki_orders_count)
                                        <a class="d-inline-block mt-2" href="{{ route('admin.joki-orders.index', ['assignee' => $member->id, 'status' => 'active']) }}">
                                            {{ $member->active_joki_orders_count }} order joki aktif
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-7">Tidak ada akun staf yang cocok dengan filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $staff->links('pagination::bootstrap-5') }}
        </div>
    </section>
    @include('konfigurasi.partials.confirm')
@endsection
