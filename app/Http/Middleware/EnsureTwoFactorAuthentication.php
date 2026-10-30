<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        // OAuth providers return to the central callback domain, while the
        // encrypted state determines the tenant that owns the connection.
        if ($request->is('oauth/email-client/*/callback')) {
            return $next($request);
        }

        // A tenant user may share the central-domain session, but 2FA and the
        // app itself must always be completed on that user's tenant domain.
        if (! $user->isSuperadmin() && $user->tenant && $request->getHost() !== $user->tenant->domain) {
            $path = blank($user->two_factor_secret)
                ? '/two-factor/setup'
                : ((bool) $request->session()->get('two_factor_verified', false) ? '/dashboard' : '/two-factor/challenge');

            return redirect()->away($request->getScheme().'://'.$user->tenant->domain.$path);
        }

        if ($request->routeIs('two-factor.*', 'logout')) {
            return $next($request);
        }

        if (blank($user->two_factor_secret)) {
            return redirect('/two-factor/setup');
        }

        if (! (bool) $request->session()->get('two_factor_verified', false)) {
            return redirect('/two-factor/challenge');
        }

        return $next($request);
    }
}
