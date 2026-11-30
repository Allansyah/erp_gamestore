<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeveloperTools
{
    public function handle(Request $request, Closure $next): Response
    {
        // Keputusan owner 30-11-2026 (opsi B): menu teknis tampil lagi untuk semua Owner (Superuser).
        $user = $request->user();
        $permissions = $user?->getAllPermissions();
        abort_unless($user?->hasRole('Superuser') || $permissions?->contains(fn ($permission) =>
            $permission->name === 'manage developer-tools' && $permission->guard_name === 'web'
        ), 403);

        return $next($request);
    }
}
