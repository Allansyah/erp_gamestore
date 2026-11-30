<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\StoreSettings;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Http\Request;

class StoreSettingsController extends Controller
{
    public function edit(Request $request)
    {
        if ($request->boolean('konfirmasi')) {
            return app(RequirePassword::class)->handle($request, fn () => redirect()->route('settings.edit'));
        }

        $confirmedAt = $request->session()->get('auth.password_confirmed_at', 0);
        $passwordTimeout = config('auth.password_timeout') ?: 10800;

        return view('konfigurasi.pengaturan-toko', [
            'title' => 'Pengaturan Toko',
            'definitions' => StoreSettings::definitions(),
            'settings' => StoreSettings::all(),
            'passwordConfirmed' => time() - $confirmedAt <= $passwordTimeout,
        ]);
    }

    public function update(Request $request)
    {
        $values = [];
        foreach (array_keys(StoreSettings::definitions()) as $key) {
            if ($request->has($key)) {
                $values[$key] = $request->input($key);
            }
        }
        if ($request->boolean('payments_present')) {
            $values['payments.enabled_channels'] ??= [];
        }
        if ($request->has('maintenance_duration')) {
            $minutes = $request->validate(['maintenance_duration' => 'required|integer|in:0,15,30,60'])['maintenance_duration'];
            $values['maintenance.until'] = (int) $minutes === 0 ? null : now()->addMinutes((int) $minutes)->toIso8601String();
        }

        StoreSettings::set($values, $request->user());

        return redirect()->route('settings.edit', ['tab' => $request->string('_tab')->toString() ?: null])
            ->with('success', 'Pengaturan toko disimpan.');
    }
}
