<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStoreSettingsOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->hasAnyRole(\App\Support\AccessCatalog::FULL_ACCESS_ROLES) && $request->user()->can('update store-settings'), 403);

        return $next($request);
    }
}
