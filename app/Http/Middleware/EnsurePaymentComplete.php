<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsurePaymentComplete
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        $billingUser = $user?->tenant?->billingUser ?? $user;

        if ($billingUser && ! $billingUser->hasCompletedPayment()) {
            return redirect()->route('payment.show');
        }

        return $next($request);
    }
}
