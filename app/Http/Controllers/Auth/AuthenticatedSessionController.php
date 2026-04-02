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
        //        $request->authenticate();
        //
        //        $request->session()->regenerate();
        //
        //        return redirect()->intended(route('dashboard', absolute: false));

        $credentials = [
            'email' => $request->email,
            'password' => $request->password,
            'status' => 'active', // Check for active user (status = 1)
        ];

        // if (auth()->attempt($credentials)) {
        if (Auth::attempt($credentials)) {

            // User is authenticated and active, proceed with login logic
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard', absolute: false));
        } else {
            // Invalid credentials or inactive user
            return back()->withErrors([
                'email' => 'Invalid credentials or your account is inactive.',
            ]);
        }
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
