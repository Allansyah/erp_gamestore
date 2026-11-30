<?php

namespace App\Http\Middleware;

use App\Support\StoreSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class StoreMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        $until = StoreSettings::get('maintenance.until');
        if ($until && Carbon::parse($until)->isFuture() && ! $request->user()?->isStaff()) {
            abort(503);
        }

        return $next($request);
    }
}
