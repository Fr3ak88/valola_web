<?php

namespace App\Http\Controllers\Email;

use App\Http\Controllers\Controller;

use App\Models\Email\EmailClientAccount;
use App\Models\Email\EmailOAuthProvider;
use App\Models\Tenant;
use App\Services\Email\EmailClientAccountLimit;
use App\Traits\Encryptable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EmailClientOAuthController extends Controller
{
    use Encryptable;

    private const PROVIDERS = ['google', 'microsoft'];
    private const MICROSOFT_SCOPES = 'offline_access User.Read Mail.ReadWrite Mail.Send';

    public function redirect(string $provider, EmailClientAccountLimit $limit)
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        if ($limit->reached()) {
            return back()->with('error', __('settings.account_limit_reached'));
        }

        $credentials = EmailOAuthProvider::where('provider', $provider)->first();

        if (! $credentials?->client_id || ! $credentials->client_secret) {
            return back()->with('error', __('settings.oauth_provider_not_configured'));
        }

        $state = Crypt::encryptString(json_encode([
            'tenant_id' => auth()->user()->tenant_id,
            'provider' => $provider,
            'expires_at' => now()->addMinutes(10)->timestamp,
            'nonce' => Str::random(40),
        ], JSON_THROW_ON_ERROR));

        return redirect()->away($this->authorizationUrl($provider, $credentials->client_id, $state));
    }

    public function callback(Request $request, string $provider)
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        Log::info('Email OAuth callback received', [
            'provider' => $provider,
            'has_code' => $request->filled('code'),
            'has_error' => $request->filled('error'),
        ]);

        if ($request->filled('error')) {
            $tenant = null;

            try {
                $state = json_decode(Crypt::decryptString($request->string('state')->toString()), true, 512, JSON_THROW_ON_ERROR);
                $tenant = Tenant::find($state['tenant_id'] ?? null);
            } catch (\Throwable) {
                // Without a valid state, the central application is the only safe redirect target.
            }

            Log::warning('Email OAuth provider returned an authorization error', [
                'provider' => $provider,
                'tenant_id' => $tenant?->id,
                'error' => $request->string('error')->toString(),
                'description' => $request->string('error_description')->toString(),
            ]);

            $message = $request->string('error_description')->toString() ?: __('email.provider_connection_cancelled');

            return $tenant
                ? redirect($this->tenantUrl($tenant).'/settings/email-client')->with('error', $message)
                : redirect(config('app.url'))->with('error', $message);
        }

        try {
            $state = json_decode(Crypt::decryptString($request->string('state')->toString()), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
        abort(403, __('settings.invalid_oauth_state'));
        }

        abort_unless(
            $state['provider'] === $provider && $state['expires_at'] >= now()->timestamp,
            403,
            'Abgelaufener OAuth-Status.'
        );

        $tenant = Tenant::findOrFail($state['tenant_id']);
        $credentials = EmailOAuthProvider::where('provider', $provider)->firstOrFail();
        $token = $this->exchangeCode($provider, $request->string('code')->toString(), $credentials);

        if (empty($token['refresh_token'])) {
            Log::warning('Email OAuth provider returned no refresh token', [
                'provider' => $provider,
                'tenant_id' => $tenant->id,
                'token_keys' => array_keys($token),
            ]);

            return redirect($this->tenantUrl($tenant).'/settings/email-client')
                ->with('error', __('email.microsoft_offline_access_missing'));
        }

        if ($this->accountLimitReached($tenant)) {
            return redirect($this->tenantUrl($tenant).'/settings/email-client')->with('error', __('settings.account_limit_reached'));
        }

        $email = $this->emailAddress($provider, $token['access_token']);
        $account = EmailClientAccount::withoutGlobalScope('tenant')->updateOrCreate([
            'tenant_id' => $tenant->id,
            'type' => 'oauth',
            'oauth_provider' => $provider,
            'oauth_email' => $email,
        ], [
            'account_name' => $email ?: ucfirst($provider),
            'oauth_refresh_token' => $this->encryptValue($token['refresh_token']),
        ]);

        Log::info('Email OAuth account stored', [
            'provider' => $provider,
            'tenant_id' => $tenant->id,
            'account_id' => $account->id,
        ]);

        return redirect($this->tenantUrl($tenant).'/settings/email-client')
                ->with('success', __('email.provider_connected', ['provider' => ucfirst($provider)]));
    }

    public function disconnect(int $account)
    {
        $account = EmailClientAccount::where('type', 'oauth')->findOrFail($account);
        $provider = $account->oauth_provider;
        $refreshToken = $account->oauth_refresh_token;

        if ($provider === 'google' && $refreshToken) {
            Http::asForm()->post('https://oauth2.googleapis.com/revoke', [
                'token' => $this->decryptIfPresent($refreshToken),
            ]);
        }

        $account->delete();

        return back()->with('success', __('email.provider_disconnected', ['provider' => ucfirst($provider)]));
    }

    private function authorizationUrl(string $provider, string $clientId, string $state): string
    {
        $parameters = [
            'client_id' => $clientId,
            'redirect_uri' => $this->callbackUrl($provider),
            'response_type' => 'code',
            'state' => $state,
        ];

        if ($provider === 'google') {
            $parameters += [
                'scope' => 'openid email profile https://www.googleapis.com/auth/gmail.modify https://www.googleapis.com/auth/gmail.send',
                'access_type' => 'offline',
                'prompt' => 'consent',
            ];

            return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($parameters);
        }

        $parameters += [
            'scope' => self::MICROSOFT_SCOPES,
            'prompt' => 'consent',
        ];

        return 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize?'.http_build_query($parameters);
    }

    private function exchangeCode(string $provider, string $code, EmailOAuthProvider $credentials): array
    {
        $parameters = [
            'client_id' => $credentials->client_id,
            'client_secret' => $this->decryptIfPresent($credentials->client_secret),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $this->callbackUrl($provider),
        ];

        if ($provider === 'microsoft') {
            $parameters['scope'] = self::MICROSOFT_SCOPES;
        }

        $response = Http::asForm()->post(
            $provider === 'google'
                ? 'https://oauth2.googleapis.com/token'
                : 'https://login.microsoftonline.com/common/oauth2/v2.0/token',
            $parameters,
        );

        if (! $response->successful()) {
            Log::warning('Email OAuth code exchange failed', [
                'provider' => $provider,
                'status' => $response->status(),
                'error' => $response->json('error'),
                'description' => $response->json('error_description'),
            ]);

            abort(422, __('email.oauth_code_failed', ['error' => $response->json('error_description') ?: __('email.unknown_microsoft_error')]));
        }

        return $response->json();
    }

    private function emailAddress(string $provider, string $accessToken): ?string
    {
        $response = $provider === 'google'
            ? Http::withToken($accessToken)->get('https://www.googleapis.com/oauth2/v3/userinfo')
            : Http::withToken($accessToken)->get('https://graph.microsoft.com/v1.0/me?$select=mail,userPrincipalName');

        if (! $response->successful()) {
            return null;
        }

        return $provider === 'google'
            ? $response->json('email')
            : $response->json('mail') ?? $response->json('userPrincipalName');
    }

    private function callbackUrl(string $provider): string
    {
        return rtrim(config('app.url'), '/')."/oauth/email-client/{$provider}/callback";
    }

    private function tenantUrl(Tenant $tenant): string
    {
        return rtrim(config('app.url'), '/');
    }

    private function accountLimitReached(Tenant $tenant): bool
    {
        $billingUser = $tenant->billingUser;
        $limit = $billingUser?->plan === 'free' ? null : max(1, $billingUser?->licensed_users ?? 1);

        return $limit !== null && EmailClientAccount::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count() >= $limit;
    }
}
