<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAvvAccepted
{
    public function handle(Request $request, Closure $next)
    {
        $tenant = $request->user()?->tenant;

        if ($tenant && ! $tenant->avv_accepted_at) {
            return redirect()->route('avv.show');
        }

        return $next($request);
    }
}
