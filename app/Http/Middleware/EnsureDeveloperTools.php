<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeveloperTools
{
    public function handle(Request $request, Closure $next): Response
    {
        $permissions = $request->user()?->getAllPermissions();
        abort_unless($permissions?->contains(fn ($permission) =>
            $permission->name === 'manage developer-tools' && $permission->guard_name === 'web'
        ), 403);

        return $next($request);
    }
}
