<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Pembeli: halaman "Akun Saya" bertampilan toko. Staf: tampilan panel admin.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view($user->isStaff() ? 'profile.edit' : 'profile.akun', [
            'user' => $user,
            'title' => 'Profil & Keamanan',
            'hasPassword' => $user->password !== null,
            'otherSessions' => $this->otherSessionCount($request),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            // Ganti email wajib password: cegah pengambilalihan akun dari sesi yang dipinjam/dicuri
            if ($user->getOriginal('password') === null) {
                return back()->withInput()->withErrors([
                    'email' => 'Buat password dulu (bagian Keamanan) sebelum mengganti email.',
                ]);
            }
            $request->validate(['current_password' => ['required', 'current_password']], [
                'current_password.required' => 'Masukkan password Anda untuk mengganti email.',
            ]);
            $user->email_verified_at = null;
        }

        $user->save();

        // AUTH-05: email baru wajib diverifikasi ulang
        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Akun Google tanpa password: kirim link pembuatan password ke email akun (alur Lupa Password).
     */
    public function createPassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->password !== null) {
            return back()->with('status', 'password-exists');
        }

        try {
            Password::sendResetLink(['email' => $user->email]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['create_password' => 'Email gagal dikirim. Coba lagi beberapa saat lagi.'], 'updatePassword');
        }

        return back()->with('status', 'password-link-sent');
    }

    /**
     * Lupa password saat ini: kirim link reset ke email TERDAFTAR akun yang sedang login (bukan email ketikan).
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        try {
            Password::sendResetLink(['email' => $request->user()->email]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['current_password' => 'Email gagal dikirim. Coba lagi beberapa saat lagi.'], 'updatePassword');
        }

        return back()->with('status', 'password-reset-link-sent');
    }

    /**
     * Keluar dari semua perangkat lain: hapus sesi lain milik user (driver sesi = database).
     */
    public function logoutOtherDevices(Request $request): RedirectResponse
    {
        $request->validateWithBag('logoutOthers', [
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => 'Masukkan password Anda.',
        ]);

        $deleted = $this->otherSessionsQuery($request)?->delete() ?? 0;

        activity('akses')->causedBy($request->user())->performedOn($request->user())
            ->withProperties(['sesi_dihapus' => $deleted])->log('keluar dari perangkat lain');

        return back()->with('status', 'other-devices-logged-out');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isStaff()) {
            return back()->withErrors([
                'password' => 'Hubungi Owner untuk menonaktifkan akun staf.',
            ], 'userDeletion');
        }

        if ($user->password === null) {
            return back()->withErrors([
                'password' => 'Buat password dulu (bagian Keamanan) sebelum menghapus akun.',
            ], 'userDeletion');
        }

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        // SEC-06: riwayat transaksi harus tetap ada
        if ($user->hasFinancialRecords()) {
            return back()->withErrors([
                'password' => 'Akun yang memiliki riwayat transaksi tidak bisa dihapus. Hubungi admin.',
            ], 'userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    private function otherSessionsQuery(Request $request)
    {
        if (config('session.driver') !== 'database') {
            return null;
        }

        return DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->where('id', '!=', $request->session()->getId());
    }

    private function otherSessionCount(Request $request): ?int
    {
        return $this->otherSessionsQuery($request)?->count();
    }
}
