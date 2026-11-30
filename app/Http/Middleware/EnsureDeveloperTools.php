<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeveloperTools
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user?->isStaff(), 403);
        abort_if($user->getRoleNames()->diff(['Joki', 'Customer'])->isEmpty(), 403);

        return $next($request);
    }
}
