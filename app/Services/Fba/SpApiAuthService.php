<?php

namespace App\Services\Fba;

use App\Models\Fba\AmazonAccount;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SpApiAuthService
{
    /**
     * Gibt einen gültigen Access Token zurück (aus Cache oder neu geholt).
     */
    public function getAccessToken(AmazonAccount $account): string
    {
        $cacheKey = "spapi_token_{$account->tenant_id}_{$account->id}";

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($account) {
            return $this->fetchAccessToken($account);
        });
    }

    /**
     * Neuen Access Token über LWA holen.
     */
    public function fetchAccessToken(AmazonAccount $account, bool $sandbox = false): string
    {
        $authUrl = 'https://api.amazon.com/auth/o2/token';

        $payload = [
            'grant_type'    => 'refresh_token',
            'client_id'     => $account->lwa_client_id,
            'client_secret' => $account->lwa_client_secret,
            'refresh_token' => $account->lwa_refresh_token,
        ];

        $resp = Http::withHeaders([
            'Content-Type' => 'application/x-www-form-urlencoded',
        ])->asForm()->post($authUrl, [
            'grant_type' => 'refresh_token',
            'refresh_token' => $payload['refresh_token'],
            'client_id' => $payload['client_id'],
            'client_secret' => $payload['client_secret'],
        ]);

        \Log::info('SP-API Curl Response', [
            'http_code' => $resp->status(),
        ]);

        if ($resp->failed()) {
            throw new \Exception("Curl {$resp->status()}: {$resp->body()}");
        }

        $data = $resp->json();

        if (!is_array($data) || !isset($data['access_token'])) {
            throw new \Exception("Ungültige Antwort vom Amazon Auth-Server: " . $resp->body());
        }

        return $data['access_token'];
    }

    /**
     * Verbindung testen — gibt true/false zurück.
     */
    public function testConnection(AmazonAccount $account, string $endpoint = 'https://sellingpartnerapi-eu.amazon.com'): array
    {
        try {
            $token = $this->fetchAccessToken($account);

            $resp = Http::withHeaders([
                'x-amz-access-token' => $token,
                'Content-Type'       => 'application/json',
            ])->get("{$endpoint}/sellers/v1/marketplaceParticipations");

            if ($resp->successful()) {
                $marketplaces = collect($resp->json('payload'))
                    ->pluck('marketplace.id')
                    ->toArray();

                return [
                    'success'      => true,
                    'marketplaces' => $marketplaces,
                    'message'      => 'Verbindung erfolgreich.',
                ];
            }

            return [
                'success' => false,
                'message' => 'Amazon API Fehler: ' . $resp->status() . ' ' . $resp->body(),
            ];

        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Verbindungsfehler: ' . $e->getMessage(),
            ];
        }
    }
}
