<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors(['email' => __('shared.invalid_credentials')])->onlyInput('email');
        }

        // Bereits auf der richtigen Subdomain → einloggen
        $currentHost = $request->getHost();
        $tenantDomain = $user->tenant?->domain;

        if (! $tenantDomain) {
            return back()->withErrors(['email' => __('shared.no_tenant')]);
        }

        if (! str_contains($tenantDomain, '.')) {
            $appHost = parse_url(config('app.url'), PHP_URL_HOST) ?? 'localhost';
            $tenantDomain = $tenantDomain . '.' . $appHost;
        }

        // Auf Hauptdomain → einloggen und direkt zum Dashboard der Subdomain
        if ($currentHost !== $tenantDomain) {
            Auth::attempt($credentials);
            $request->session()->regenerate();
            $request->session()->put('two_factor_verified', false);

            $twoFactorPath = filled($user->two_factor_secret) ? '/two-factor/challenge' : '/two-factor/setup';

            return redirect($this->tenantUrl($user->tenant->domain) . $twoFactorPath);
        }

        // Auf Subdomain → einloggen
        Auth::attempt($credentials);
        $request->session()->regenerate();
        $request->session()->put('two_factor_verified', false);

        return redirect()->intended(
            filled($user->two_factor_secret) ? route('two-factor.challenge') : route('two-factor.setup')
        );
    }

    private function tenantUrl(string $domain): string
    {
        // domain ist evtl. nur der Slug (z.B. "ilp") → Hauptdomain anhängen
        if (! str_contains($domain, '.')) {
            $appHost = parse_url(config('app.url'), PHP_URL_HOST) ?? 'localhost';
            $domain = $domain . '.' . $appHost;
        }

        $scheme = request()->secure() ? 'https' : 'http';
        return $scheme . '://' . $domain;
    }
}
