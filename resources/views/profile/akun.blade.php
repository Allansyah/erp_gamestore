@extends('layouts.akun')

@section('title', 'Profil & Keamanan — ' . config('store.name'))
@section('akun-title', 'Profil & Keamanan')
@section('akun-subtitle', 'Atur data diri dan keamanan akun Anda.')

@section('akun-content')
    @php
        $statusMessages = [
            'profile-updated' => 'Data diri berhasil disimpan.',
            'password-updated' => 'Password berhasil diganti.',
            'password-link-sent' => 'Link untuk membuat password sudah dikirim ke email Anda. Cek kotak masuk atau folder spam.',
            'password-exists' => 'Akun Anda sudah punya password.',
            'other-devices-logged-out' => 'Semua perangkat lain sudah dikeluarkan dari akun Anda.',
            'verification-link-sent' => 'Link verifikasi baru sudah dikirim ke email Anda.',
        ];
    @endphp

    @if (session('status') && isset($statusMessages[session('status')]))
        <div class="mb-6 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 p-4 text-sm font-semibold" role="status">
            {{ $statusMessages[session('status')] }}
        </div>
    @endif

    <div class="space-y-6">
        {{-- Kartu 1: Data Diri --}}
        <section class="bg-slate-900 border border-white/10 rounded-2xl p-5 sm:p-6">
            <h2 class="text-lg font-black text-white">Data Diri</h2>
            <p class="mt-1 text-sm text-slate-400">Perbarui nama, email, dan data kontak Anda.</p>

            <form id="send-verification" method="post" action="{{ route('verification.send') }}">
                @csrf
            </form>

            <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
                @csrf
                @method('patch')

                <div>
                    <label for="name" class="block mb-2 text-sm font-semibold text-slate-200">Nama lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name"
                        class="w-full rounded-xl bg-slate-950 border border-white/10 px-4 py-3 text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach ($errors->get('name') as $message)
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @endforeach
                </div>

                <div>
                    <label for="email" class="block mb-2 text-sm font-semibold text-slate-200">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
                        class="w-full rounded-xl bg-slate-950 border border-white/10 px-4 py-3 text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach ($errors->get('email') as $message)
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @endforeach
                    @if (! $user->hasVerifiedEmail())
                        <p class="mt-2 text-sm text-amber-300">
                            Email belum diverifikasi.
                            <button type="submit" form="send-verification" class="font-bold underline hover:text-amber-200">Kirim ulang link verifikasi</button>
                        </p>
                    @endif
                </div>

                <div>
                    <label for="username" class="block mb-2 text-sm font-semibold text-slate-200">Username (opsional)</label>
                    <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}"
                        class="w-full rounded-xl bg-slate-950 border border-white/10 px-4 py-3 text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-indigo-500">
                    <p class="mt-2 text-sm text-slate-400">Huruf, angka, - dan _. Bisa diganti kapan saja.</p>
                    @foreach ($errors->get('username') as $message)
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @endforeach
                </div>

                <div>
                    <label for="phone" class="block mb-2 text-sm font-semibold text-slate-200">Nomor HP / WhatsApp (opsional)</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" placeholder="08xxxxxxxxxx" autocomplete="tel"
                        class="w-full rounded-xl bg-slate-950 border border-white/10 px-4 py-3 text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-indigo-500">
                    <p class="mt-2 text-sm text-slate-400">Dipakai admin bila perlu menghubungi Anda soal pesanan.</p>
                    @foreach ($errors->get('phone') as $message)
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @endforeach
                </div>

                @if ($hasPassword)
                    <div>
                        <label for="current_password" class="block mb-2 text-sm font-semibold text-slate-200">Password saat ini</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                            class="w-full rounded-xl bg-slate-950 border border-white/10 px-4 py-3 text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-indigo-500">
                        <p class="mt-2 text-sm text-slate-400">Wajib diisi hanya jika Anda mengganti email.</p>
                        @foreach ($errors->get('current_password') as $message)
                            <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-slate-400">Untuk mengganti email, buat password dulu di bagian Keamanan.</p>
                    @foreach ($errors->get('current_password') as $message)
                        <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                    @endforeach
                @endif

                <button type="submit" class="inline-flex items-center justify-center bg-indigo-600 hover:bg-indigo-500 rounded-xl px-5 py-3 font-bold">Simpan Perubahan</button>
            </form>
        </section>

        {{-- Kartu 2: Keamanan --}}
        <section class="bg-slate-900 border border-white/10 rounded-2xl p-5 sm:p-6">
            <h2 class="text-lg font-black text-white">Keamanan</h2>

            @if (! empty($user->google_id))
                <span class="inline-flex items-center gap-2 mt-3 rounded-xl bg-indigo-500/10 border border-indigo-500/30 px-3 py-2 text-sm font-bold text-indigo-300">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                    Terhubung dengan Google
                </span>
            @endif

            @if ($hasPassword)
                <div class="mt-6 pt-6 border-t border-white/10">
                    <h3 class="font-bold text-white">Ganti Password</h3>
                    <p class="mt-1 text-sm text-slate-400">Minimal 8 karakter, wajib ada huruf dan angka. Jangan pakai password yang sama dengan situs lain.</p>

                    <form method="post" action="{{ route('password.update') }}" x-data="{ show: false }" class="mt-4 space-y-5">
                        @csrf
                        @method('put')

                        <div>
                            <label for="update_password_current_password" class="block mb-2 text-sm font-semibold text-slate-200">Password saat ini</label>
                            <input id="update_password_current_password" name="current_password" type="password" :type="show ? 'text' : 'password'" autocomplete="current-password"
                                class="w-full rounded-xl bg-slate-950 border border-white/10 px-4 py-3 text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($errors->updatePassword->get('current_password') as $message)
                                <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                            @endforeach
                        </div>

                        <div>
                            <label for="update_password_password" class="block mb-2 text-sm font-semibold text-slate-200">Password baru</label>
                            <input id="update_password_password" name="password" type="password" :type="show ? 'text' : 'password'" autocomplete="new-password"
                                class="w-full rounded-xl bg-slate-950 border border-white/10 px-4 py-3 text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($errors->updatePassword->get('password') as $message)
                                <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                            @endforeach
                        </div>

                        <div>
                            <label for="update_password_password_confirmation" class="block mb-2 text-sm font-semibold text-slate-200">Ulangi password baru</label>
                            <input id="update_password_password_confirmation" name="password_confirmation" type="password" :type="show ? 'text' : 'password'" autocomplete="new-password"
                                class="w-full rounded-xl bg-slate-950 border border-white/10 px-4 py-3 text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($errors->updatePassword->get('password_confirmation') as $message)
                                <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                            @endforeach
                        </div>

                        <button type="button" @click="show = !show" class="min-h-[44px] rounded-xl border border-white/10 px-4 py-2 text-sm font-bold text-slate-300 hover:bg-white/5">
                            <span x-show="!show">Tampilkan password</span>
                            <span x-show="show" x-cloak style="display: none;">Sembunyikan password</span>
                        </button>

                        <div>
                            <button type="submit" class="inline-flex items-center justify-center bg-indigo-600 hover:bg-indigo-500 rounded-xl px-5 py-3 font-bold">Ganti Password</button>
                        </div>
                    </form>
                </div>

                <div class="mt-6 pt-6 border-t border-white/10">
                    <h3 class="font-bold text-white">Keluar dari Perangkat Lain</h3>
                    <p class="mt-1 text-sm text-slate-400">Keluarkan akun Anda dari semua HP/komputer lain, misalnya bila lupa logout di perangkat orang lain.</p>
                    @if ($otherSessions !== null)
                        <p class="mt-2 text-sm text-slate-300">Sesi aktif di perangkat lain: {{ $otherSessions }}</p>
                    @endif

                    <form method="post" action="{{ route('profile.logout-others') }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="logout_others_password" class="block mb-2 text-sm font-semibold text-slate-200">Password saat ini</label>
                            <input id="logout_others_password" name="password" type="password" autocomplete="current-password"
                                class="w-full rounded-xl bg-slate-950 border border-white/10 px-4 py-3 text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($errors->logoutOthers->get('password') as $message)
                                <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                            @endforeach
                        </div>
                        <button type="submit" class="inline-flex items-center justify-center bg-indigo-600 hover:bg-indigo-500 rounded-xl px-5 py-3 font-bold">Keluarkan Perangkat Lain</button>
                    </form>
                </div>
            @else
                <div class="mt-4 rounded-2xl bg-indigo-500/10 border border-indigo-500/30 p-4 text-sm text-indigo-200">
                    Akun ini masuk dengan Google dan belum punya password. Buat password agar Anda juga bisa login dengan email & password.
                </div>
                <form method="post" action="{{ route('profile.create-password') }}" class="mt-4">
                    @csrf
                    @foreach ($errors->updatePassword->get('create_password') as $message)
                        <p class="mb-2 text-sm text-red-400">{{ $message }}</p>
                    @endforeach
                    <button type="submit" class="inline-flex items-center justify-center bg-indigo-600 hover:bg-indigo-500 rounded-xl px-5 py-3 font-bold">Buat Password</button>
                </form>
                <p class="mt-2 text-sm text-slate-400">Kami akan mengirim link pembuatan password ke {{ $user->email }}.</p>
            @endif
        </section>

        {{-- Kartu 3: Hapus Akun (zona bahaya) --}}
        <section class="bg-slate-900 border border-red-500/30 rounded-2xl p-5 sm:p-6" x-data="{ open: {{ $errors->userDeletion->isNotEmpty() ? 'true' : 'false' }} }">
            <h2 class="text-lg font-black text-white">Hapus Akun</h2>
            <p class="mt-2 text-sm text-slate-400">Akun yang dihapus tidak bisa dikembalikan. Akun yang sudah pernah bertransaksi (beli akun, joki, refund) tidak bisa dihapus demi catatan transaksi — hubungi admin untuk menonaktifkannya.</p>

            @if ($hasPassword)
                <div class="mt-5">
                    <button type="button" @click="open = true" class="inline-flex items-center justify-center bg-red-600 hover:bg-red-500 rounded-xl px-5 py-3 font-bold">Hapus Akun Saya</button>
                </div>

                <form method="post" action="{{ route('profile.destroy') }}" x-show="open" x-cloak style="display: none;" class="mt-5 space-y-4 rounded-2xl bg-slate-950 border border-red-500/30 p-4 sm:p-5">
                    @csrf
                    @method('delete')

                    <div>
                        <label for="delete_password" class="block mb-2 text-sm font-semibold text-slate-200">Masukkan password untuk konfirmasi</label>
                        <input id="delete_password" name="password" type="password" autocomplete="current-password"
                            class="w-full rounded-xl bg-slate-950 border border-white/10 px-4 py-3 text-white placeholder-slate-500 focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach ($errors->userDeletion->get('password') as $message)
                            <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="inline-flex items-center justify-center bg-red-600 hover:bg-red-500 rounded-xl px-5 py-3 font-bold">Ya, Hapus Akun Permanen</button>
                        <button type="button" @click="open = false" class="inline-flex items-center justify-center rounded-xl border border-white/10 px-5 py-3 font-bold text-slate-300 hover:bg-white/5">Batal</button>
                    </div>
                </form>
            @else
                <p class="mt-4 text-sm text-slate-400">Buat password dulu di bagian Keamanan sebelum menghapus akun.</p>
                @foreach ($errors->userDeletion->get('password') as $message)
                    <p class="mt-2 text-sm text-red-400">{{ $message }}</p>
                @endforeach
            @endif
        </section>
    </div>
@endsection
