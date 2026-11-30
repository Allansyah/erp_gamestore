@extends('layouts.main')

@section('content')
    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif
    @if (session('staff_orders'))
        <div class="alert alert-warning" role="status">
            Order joki aktif yang masih ditugaskan: {{ session('staff_orders.count') }}.
            @if (session('staff_orders.count'))
                <a href="{{ session('staff_orders.url') }}" class="alert-link">Buka daftar order untuk mengalihkan tugas</a>.
            @endif
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($passwordConfirmed)
        <div class="card mb-5">
            <div class="card-body">
                <h2 class="fs-4 mb-4">Tambah Staf</h2>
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
                    <div class="col-md-2">
                        <label class="form-label" for="staff-role">Peran</label>
                        <select class="form-select" id="staff-role" name="role" required>
                            @foreach (\App\Models\User::STAFF_INVITE_ROLES as $role)
                                <option value="{{ $role }}" @selected(old('role') === $role)>{{ \App\Models\User::roleLabel($role) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-primary">Tambah dan kirim tautan</button>
                    </div>
                </form>
            </div>
        </div>
    @else
        <div class="alert alert-info">
            <a href="{{ route('user.confirm') }}" class="alert-link">Konfirmasi password</a> untuk menambah atau mengelola akun staf.
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table align-middle table-row-bordered gy-4">
                    <thead>
                        <tr class="fw-bold">
                            <th scope="col">Nama</th>
                            <th scope="col">Email</th>
                            <th scope="col">Peran</th>
                            <th scope="col">Status</th>
                            <th scope="col">2FA</th>
                            <th scope="col">Login terakhir</th>
                            @if ($passwordConfirmed)
                                <th scope="col">Tindakan</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            @php($hasJokiRole = $member->hasRole('Joki'))
                            <tr>
                                <th scope="row" class="fw-semibold">{{ $member->name }}</th>
                                <td>{{ $member->email }}</td>
                                <td>{{ $member->roles->map(fn ($role) => \App\Models\User::roleLabel($role->name))->join(', ') }}</td>
                                <td><span class="badge {{ $member->isActive() ? 'badge-light-success' : 'badge-light-danger' }}">{{ $member->isActive() ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td>{{ $member->two_factor_confirmed_at ? 'Aktif' : 'Belum aktif' }}</td>
                                <td>{{ $member->last_login_at?->format('d/m/Y H:i') ?? 'Belum tercatat' }}</td>
                                @if ($passwordConfirmed)
                                    <td>
                                        <div class="d-flex flex-wrap gap-2">
                                            <form method="POST" action="{{ route('user.reset-password', $member) }}">
                                                @csrf
                                                <button class="btn btn-sm btn-light-primary">Kirim tautan reset</button>
                                            </form>
                                            @unless ($member->is(auth()->user()))
                                                @if ($member->two_factor_confirmed_at)
                                                    <form method="POST" action="{{ route('user.reset-two-factor', $member) }}" onsubmit="return confirm('Reset 2FA dan cabut semua sesi akun ini?')">
                                                        @csrf
                                                        <button class="btn btn-sm btn-light-warning">Reset 2FA</button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('user.status', $member) }}"
                                                    @if ($member->isActive())
                                                        onsubmit="return confirm(this.dataset.message)"
                                                        data-message="{{ $hasJokiRole ? 'Nonaktifkan akun ini? Order joki aktif yang masih ditugaskan: ' . $member->active_joki_orders_count . '.' : 'Nonaktifkan dan cabut semua sesi akun ini?' }}"
                                                    @endif>
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="is_active" value="{{ $member->isActive() ? 0 : 1 }}">
                                                    <button class="btn btn-sm {{ $member->isActive() ? 'btn-light-danger' : 'btn-light-success' }}">
                                                        {{ $member->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endunless
                                        </div>
                                        @if ($hasJokiRole && $member->active_joki_orders_count)
                                            <a class="d-inline-block mt-2" href="{{ route('admin.joki-orders.index', ['assignee' => $member->id, 'status' => 'active']) }}">
                                                {{ $member->active_joki_orders_count }} order joki aktif
                                            </a>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $staff->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection
