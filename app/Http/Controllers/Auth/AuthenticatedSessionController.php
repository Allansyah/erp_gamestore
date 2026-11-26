<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class    AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('login_new');
    }
    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // authenticate(): cek kredensial + status aktif + rate limit (5x gagal → terkunci sementara)
        $request->authenticate();

        $request->session()->regenerate();

        // Redirect sesuai role (AUTH-01): staf → dashboard, customer → storefront
        $isStaff = $request->user()->roles()->where('name', '!=', 'Customer')->exists();

        return redirect()->intended(route($isStaff ? 'dashboard' : 'beranda', absolute: false));
    }



    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
