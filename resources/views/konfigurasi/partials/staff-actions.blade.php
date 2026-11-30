@php
    $actor = auth()->user();
    $statusAction = $member->isActive() ? 'disable' : 'enable';
    $statusLabel = $member->isActive() ? 'Nonaktifkan' : 'Aktifkan';
    $actions = [
        ['reset-password', 'Kirim tautan reset', 'user.reset-password', 'POST', 'primary', 'Kirim tautan atur password ke '.$member->email.'?'],
        ['reset-two-factor', 'Reset 2FA', 'user.reset-two-factor', 'POST', 'warning', 'Reset 2FA dan cabut semua sesi akun ini?'],
        [$statusAction, $statusLabel, 'user.status', 'PATCH', $member->isActive() ? 'danger' : 'success',
            $member->isActive() ? 'Nonaktifkan akun dan cabut semua sesi?'.($member->active_joki_orders_count ? ' Order joki aktif yang masih ditugaskan: '.$member->active_joki_orders_count.'.' : '') : null],
        ['delete', 'Hapus', 'user.destroy', 'DELETE', 'danger', 'Hapus akun staf ini secara permanen? Untuk menghentikan akses sambil menyimpan akun, pilih Nonaktifkan.'],
    ];
@endphp

<div class="d-flex flex-wrap gap-2">
    @foreach ($actions as [$action, $label, $route, $method, $tone, $confirmation])
        @php
            $reason = \App\Support\StaffAccountAccess::blockedReason($actor, $member, $action, $activeOwners);
            $reason ??= $action === 'reset-two-factor' && ! $member->two_factor_confirmed_at ? '2FA belum diaktifkan' : null;
        @endphp
        @if ($reason)
            @include('konfigurasi.partials.staff-locked', ['reason' => $reason, 'label' => $label])
        @elseif (! $passwordConfirmed)
            <a class="btn btn-sm btn-light-{{ $tone }}" href="{{ route('user.confirm') }}">{{ $label }}</a>
        @else
            <form method="POST" action="{{ route($route, $member) }}"
                @if ($confirmation) data-access-confirm="{{ $confirmation }}" data-confirm-label="{{ $label }}" @endif>
                @csrf
                @if ($method !== 'POST') @method($method) @endif
                @if ($route === 'user.status')
                    <input type="hidden" name="is_active" value="{{ $member->isActive() ? 0 : 1 }}">
                @endif
                <button class="btn btn-sm btn-light-{{ $tone }}">{{ $label }}</button>
            </form>
        @endif
    @endforeach
    @php($reason = \App\Support\StaffAccountAccess::blockedReason($actor, $member, 'role', $activeOwners))
    @if ($reason)
        @include('konfigurasi.partials.staff-locked', ['reason' => $reason, 'label' => 'Ubah jabatan'])
    @elseif (! $passwordConfirmed)
        <a class="btn btn-sm btn-light-primary" href="{{ route('user.confirm') }}">Ubah jabatan</a>
    @else
        <details class="w-100">
            <summary class="text-primary fw-semibold py-1">Ubah jabatan</summary>
            <form method="POST" action="{{ route('user.role', $member) }}" class="mt-2"
                data-access-confirm="Ganti jabatan dan keluarkan akun ini dari semua perangkat?" data-confirm-label="Simpan jabatan">
                @csrf
                @method('PATCH')
                <label class="visually-hidden" for="staff-role-{{ $member->id }}">Jabatan baru untuk {{ $member->name }}</label>
                <div class="input-group input-group-sm">
                    <select class="form-select" id="staff-role-{{ $member->id }}" name="role" required>
                        <option value="">Pilih jabatan</option>
                        @foreach ($roles as $role)
                            @continue($role->name === 'Superuser' && ! $actor->hasRole('Superuser'))
                            <option value="{{ $role->name }}" @selected($member->hasRole($role->name))>{{ \App\Models\User::roleLabel($role->name) }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-light-primary">Simpan</button>
                </div>
            </form>
        </details>
    @endif
</div>
