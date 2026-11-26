<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya staf (user yang punya role selain Customer) yang boleh mengakses area admin.
 * User tanpa role / role Customer → 403. Hak per aksi tetap dicek via Gate di controller.
 */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->roles()->where('name', '!=', 'Customer')->exists()) {
            abort(403);
        }

        return $next($request);
    }
}
