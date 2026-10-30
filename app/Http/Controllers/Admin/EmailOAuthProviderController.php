<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Email\EmailOAuthProvider;
use App\Traits\Encryptable;
use Illuminate\Http\Request;

class EmailOAuthProviderController extends Controller
{
    use Encryptable;

    public function edit()
    {
        $providers = EmailOAuthProvider::query()
            ->whereIn('provider', ['google', 'microsoft'])
            ->get()
            ->keyBy('provider');

        return view('admin.system.email-oauth', compact('providers'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'google_client_id' => 'nullable|string|max:255',
            'google_client_secret' => 'nullable|string|max:4096',
            'microsoft_client_id' => 'nullable|string|max:255',
            'microsoft_client_secret' => 'nullable|string|max:4096',
            'microsoft_client_secret_expires_at' => 'nullable|date',
        ]);

        foreach (['google', 'microsoft'] as $provider) {
            $settings = EmailOAuthProvider::firstOrNew(['provider' => $provider]);
            $settings->client_id = $data["{$provider}_client_id"];

            if ($provider === 'microsoft') {
                $expiresAt = $data['microsoft_client_secret_expires_at'];
                if ($expiresAt !== $settings->client_secret_expires_at?->toDateString()) {
                    $settings->client_secret_expires_at = $expiresAt;
                    $settings->expiry_reminder_sent_at = null;
                }
            }

            if (filled($data["{$provider}_client_secret"] ?? null)) {
                $settings->client_secret = $this->encryptValue($data["{$provider}_client_secret"]);
            }

            $settings->save();
        }

        return back()->with('success', __('shared.oauth_saved'));
    }
}
