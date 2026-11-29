@extends('layouts.main')

@section('title', 'Profil & Keamanan')

@section('content')
    {{-- Pesan status --}}
    @if (session('status') === 'profile-updated')
        <div class="alert alert-success" role="status">Data diri berhasil disimpan.</div>
    @elseif (session('status') === 'password-updated')
        <div class="alert alert-success" role="status">Password berhasil diganti.</div>
    @elseif (session('status') === 'password-reset-link-sent')
        <div class="alert alert-success" role="status">Link untuk mengganti password sudah dikirim ke email Anda. Cek kotak masuk atau folder spam.</div>
    @elseif (session('status') === 'password-link-sent')
        <div class="alert alert-success" role="status">Link untuk membuat password sudah dikirim ke email Anda. Cek kotak masuk atau folder spam.</div>
    @elseif (session('status') === 'password-exists')
        <div class="alert alert-success" role="status">Akun Anda sudah punya password.</div>
    @elseif (session('status') === 'other-devices-logged-out')
        <div class="alert alert-success" role="status">Semua perangkat lain sudah dikeluarkan dari akun Anda.</div>
    @elseif (session('status') === 'verification-link-sent')
        <div class="alert alert-success" role="status">Link verifikasi baru sudah dikirim ke email Anda.</div>
    @endif

    {{-- Kartu 1 — Data Diri --}}
    <div class="card mb-5">
        <div class="card-body">
            <h2 class="fs-5 fw-bold text-dark mb-5">Data Diri</h2>

            <form id="send-verification" method="post" action="{{ route('verification.send') }}">
                @csrf
            </form>

            <form method="post" action="{{ route('profile.update') }}">
                @csrf
                @method('patch')

                <div class="mb-5">
                    <label for="name" class="form-label fw-semibold">Nama lengkap</label>
                    <input id="name" name="name" type="text" class="form-control form-control-solid"
                        value="{{ old('name', $user->name) }}" required autofocus autocomplete="name" />
                    @foreach ($errors->get('name') as $message)
                        <div class="text-danger fs-7 mt-2">{{ $message }}</div>
                    @endforeach
                </div>

                <div class="mb-5">
                    <label for="email" class="form-label fw-semibold">Email</label>
                    <input id="email" name="email" type="email" class="form-control form-control-solid"
                        value="{{ old('email', $user->email) }}" required autocomplete="username" />
                    @foreach ($errors->get('email') as $message)
                        <div class="text-danger fs-7 mt-2">{{ $message }}</div>
                    @endforeach

                    @if (! $user->hasVerifiedEmail())
                        <div class="form-text text-warning mt-2">Email belum diverifikasi.</div>
                        <button type="submit" form="send-verification"
                            class="btn btn-link btn-sm p-0 mt-1">Kirim ulang link verifikasi</button>
                    @endif
                </div>

                <div class="mb-5">
                    <label for="username" class="form-label fw-semibold">Username (opsional)</label>
                    <input id="username" name="username" type="text" class="form-control form-control-solid"
                        value="{{ old('username', $user->username) }}" autocomplete="nickname" />
                    <div class="form-text text-muted">Huruf, angka, - dan _. Bisa diganti kapan saja.</div>
                    @foreach ($errors->get('username') as $message)
                        <div class="text-danger fs-7 mt-2">{{ $message }}</div>
                    @endforeach
                </div>

                <div class="mb-5">
                    <label for="phone" class="form-label fw-semibold">Nomor HP / WhatsApp (opsional)</label>
                    <input id="phone" name="phone" type="tel" class="form-control form-control-solid"
                        value="{{ old('phone', $user->phone) }}" placeholder="08xxxxxxxxxx" autocomplete="tel" />
                    <div class="form-text text-muted">Dipakai admin bila perlu menghubungi Anda soal pesanan.</div>
                    @foreach ($errors->get('phone') as $message)
                        <div class="text-danger fs-7 mt-2">{{ $message }}</div>
                    @endforeach
                </div>

                @if ($hasPassword)
                    <div class="mb-5">
                        <label for="current_password" class="form-label fw-semibold">Password saat ini</label>
                        <input id="current_password" name="current_password" type="password"
                            class="form-control form-control-solid" autocomplete="current-password" />
                        <div class="form-text text-muted">Wajib diisi hanya jika Anda mengganti email.</div>
                        @foreach ($errors->get('current_password') as $message)
                            <div class="text-danger fs-7 mt-2">{{ $message }}</div>
                        @endforeach
                    </div>
                @else
                    <div class="form-text text-muted mb-5">Untuk mengganti email, buat password dulu di bagian Keamanan.</div>
                @endif

                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    {{-- Kartu 2 — Keamanan --}}
    <div class="card mb-5">
        <div class="card-body">
            <h2 class="fs-5 fw-bold text-dark mb-5">Keamanan</h2>

            @if (! empty($user->google_id))
                <div class="mb-5">
                    <span class="badge badge-light-success">Terhubung dengan Google</span>
                </div>
            @endif

            @if ($hasPassword)
                <h3 class="fs-6 fw-bold text-dark mb-3">Ganti Password</h3>

                <div>
                    <form method="post" action="{{ route('password.update') }}">
                        @csrf
                        @method('put')

                        <div class="mb-5">
                            <label for="update_password_current_password" class="form-label fw-semibold">Password saat ini</label>
                            <input id="update_password_current_password" name="current_password" type="password"
                                class="form-control form-control-solid" autocomplete="current-password" />
                            @foreach ($errors->updatePassword->get('current_password') as $message)
                                <div class="text-danger fs-7 mt-2">{{ $message }}</div>
                            @endforeach
                        </div>

                        <div class="mb-5">
                            <label for="update_password_password" class="form-label fw-semibold">Password baru</label>
                            <input id="update_password_password" name="password" type="password"
                                class="form-control form-control-solid" autocomplete="new-password" />
                            <div class="form-text text-muted">Admin: minimal 12 karakter dengan huruf besar, huruf kecil, angka, dan simbol. Penjoki: minimal 8 karakter dengan huruf dan angka.</div>
                            @foreach ($errors->updatePassword->get('password') as $message)
                                <div class="text-danger fs-7 mt-2">{{ $message }}</div>
                            @endforeach
                        </div>

                        <div class="mb-5">
                            <label for="update_password_password_confirmation" class="form-label fw-semibold">Ulangi password baru</label>
                            <input id="update_password_password_confirmation" name="password_confirmation" type="password"
                                class="form-control form-control-solid" autocomplete="new-password" />
                            @foreach ($errors->updatePassword->get('password_confirmation') as $message)
                                <div class="text-danger fs-7 mt-2">{{ $message }}</div>
                            @endforeach
                        </div>

                        <div>
                            <button type="submit" class="btn btn-primary">Ganti Password</button>
                        </div>
                    </form>
                    <form method="post" action="{{ route('profile.reset-link') }}" class="mt-4">
                        @csrf
                        <span class="text-muted fs-7">Lupa password saat ini?</span>
                        <button type="submit" class="btn btn-link btn-sm p-0 ms-1 align-baseline">Kirim link reset ke email saya</button>
                        <div class="form-text text-muted">Link dikirim ke {{ $user->email }} dan hanya berlaku sekali.</div>
                    </form>
                </div>

                <hr class="my-8" />

                <h3 class="fs-6 fw-bold text-dark mb-3">Keluar dari Perangkat Lain</h3>
                <p class="text-muted fs-7">Keluarkan akun Anda dari semua HP/komputer lain, misalnya bila lupa logout di perangkat orang lain.</p>

                @if ($otherSessions !== null)
                    <p class="fw-semibold">Sesi aktif di perangkat lain: {{ $otherSessions }}</p>
                @endif

                <form method="post" action="{{ route('profile.logout-others') }}">
                    @csrf

                    <div class="mb-5">
                        <label for="logout_others_password" class="form-label fw-semibold">Password saat ini</label>
                        <input id="logout_others_password" name="password" type="password"
                            class="form-control form-control-solid" autocomplete="current-password" />
                        @foreach ($errors->logoutOthers->get('password') as $message)
                            <div class="text-danger fs-7 mt-2">{{ $message }}</div>
                        @endforeach
                    </div>

                    <button type="submit" class="btn btn-primary">Keluarkan Perangkat Lain</button>
                </form>
            @else
                <div class="d-flex align-items-center bg-light-primary rounded p-5 mb-5">
                    <div>
                        <p class="mb-0">Akun ini masuk dengan Google dan belum punya password. Buat password agar Anda juga bisa login dengan email &amp; password.</p>
                    </div>
                </div>

                <form method="post" action="{{ route('profile.create-password') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Buat Password</button>
                </form>

                <div class="form-text text-muted mt-2">Kami akan mengirim link pembuatan password ke {{ $user->email }}.</div>
                @foreach ($errors->updatePassword->get('create_password') as $message)
                    <div class="text-danger fs-7 mt-2">{{ $message }}</div>
                @endforeach
            @endif
        </div>
    </div>

    {{-- Kartu 3 — Hapus Akun --}}
    <div class="card mb-5">
        <div class="card-body">
            <h2 class="fs-5 fw-bold text-dark mb-3">Hapus Akun</h2>
            <p class="text-muted fs-7 mb-0">Akun staf hanya bisa dinonaktifkan oleh Superuser/Administrator di menu Configuration › Users.</p>
        </div>
    </div>
@endsection
