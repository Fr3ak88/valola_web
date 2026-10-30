<?php

namespace App\Integrations\Jtl\Services;

use App\Models\Tenant;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class JtlWawiApiService
{
    private const CLOUD_BASE_URL = 'https://api.jtl-cloud.com/erp';
    private const CLOUD_AUTH_URL = 'https://auth.jtl-cloud.com';

    private Tenant $tenant;
    private string $mode; // 'onpremise' | 'cloud' | 'none'

    public function __construct(Tenant $tenant)
    {
        $this->tenant = $tenant;
        $this->mode = $this->detectMode();
    }

    private function detectMode(): string
    {
        if (!empty($this->tenant->jtl_cloud_client_id)) {
            return 'cloud';
        }
        if (!empty($this->tenant->jtl_api_host)) {
            return 'onpremise';
        }
        if (!empty($this->tenant->jtl_api_key)) {
            return 'apikey';
        }
        return 'none';
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function isConfigured(): bool
    {
        return $this->mode !== 'none';
    }

    public function isAuthenticated(): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }

        if ($this->mode === 'onpremise') {
            return !empty($this->tenant->jtl_api_key);
        }

        return !empty($this->tenant->jtl_api_token)
            && $this->tenant->jtl_api_token_expires_at
            && $this->tenant->jtl_api_token_expires_at->isFuture();
    }

    public function getTenantId(): string
    {
        return $this->mode === 'cloud'
            ? ($this->tenant->jtl_cloud_tenant_id ?? '')
            : ($this->tenant->jtl_tenant_id ?? '');
    }

    private function getBaseUrl(): string
    {
        return match ($this->mode) {
            'onpremise' => $this->onPremiseBaseUrl($this->tenant->jtl_api_host ?? '', $this->tenant->jtl_api_tenant),
            default     => self::CLOUD_BASE_URL,
        };
    }

    // ── OnPremise: App registrieren (2-Schritt) ────────────────

    private const ONPREMISE_APP_ID = 'valola';
    private const ONPREMISE_APP_VERSION = '1.0.0';
    private const ONPREMISE_CHALLENGE = 'fritzler123456789012345678';
    private const ONPREMISE_APP_ICON = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    private function onPremiseBaseUrl(string $host, ?string $apiTenant = null): string
    {
        $host = preg_replace('#/api/[^/]+/?$#', '', rtrim(trim($host), '/'));

        if (str_starts_with($host, 'http://')) {
            $host = 'https://' . substr($host, 7);
        } elseif (!str_starts_with($host, 'https://')) {
            $host = 'https://' . $host;
        }

        return rtrim($host, '/') . '/api/' . rawurlencode($apiTenant ?: 'eazybusiness');
    }

    public function registerApp(string $host, string $apiTenant): array
    {
        $baseUrl = $this->onPremiseBaseUrl($host, $apiTenant);

        // Schritt 1: POST /api/eazybusiness/authentication
        try {
            $response = Http::connectTimeout(10)
                ->timeout(30)
                // The Wawi server uses a self-signed TLS certificate.
                ->withOptions(['verify' => false])
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'api-version' => '2.0',
                    'x-appid' => self::ONPREMISE_APP_ID . '/' . self::ONPREMISE_APP_VERSION,
                    'x-appversion' => self::ONPREMISE_APP_VERSION,
                    'x-challengecode' => self::ONPREMISE_CHALLENGE,
                ])
                ->post("{$baseUrl}/authentication", [
                    'AppId' => self::ONPREMISE_APP_ID,
                    'DisplayName' => 'Valola',
                    'Description' => 'Valola-Integration fuer JTL-Wawi',
                    'Version' => self::ONPREMISE_APP_VERSION,
                    'ProviderName' => 'Valola',
                    'ProviderWebsite' => 'https://valola.de',
                    'MandatoryApiScopes' => [
                        'items.read',
                        'items.write',
                        'salesorders.read',
                        'salesorders.write',
                        'inventories.read',
                        'inventories.write',
                        'purchaseorders.read',
                        'purchaseorders.write',
                        'returns.read',
                        'returns.write',
                        'suppliers.read',
                    ],
                    'OptionalApiScopes' => [],
                    'AppIcon' => self::ONPREMISE_APP_ICON,
                    'RegistrationType' => 1,
                ]);
        } catch (ConnectionException $e) {
            throw new \RuntimeException("JTL-Wawi unter {$baseUrl} nicht erreichbar: {$e->getMessage()}", previous: $e);
        }

        if ($response->failed()) {
            $statusCode = $response->status();
            $body = mb_strimwidth($response->body(), 0, 500, '...');
            throw new \RuntimeException("JTL-Wawi Registrierung fehlgeschlagen an {$baseUrl}/authentication (HTTP {$statusCode}): {$body}");
        }

        $data = $response->json();
        $registrationId = $data['RegistrationRequestId'] ?? $data['registrationRequestId'] ?? null;

        if (!$registrationId) {
            throw new \RuntimeException('JTL-Wawi hat keine RegistrationRequestId zurückgegeben: ' . json_encode($data));
        }

        $this->tenant->update([
            'jtl_api_host' => preg_replace('#/api/[^/]+/?$#', '', rtrim($host, '/')),
            'jtl_api_tenant' => $apiTenant,
        ]);

        return ['registrationId' => $registrationId, 'raw' => $data];
    }

    public function confirmRegistration(string $host, string $apiTenant, string $registrationId): string
    {
        $baseUrl = $this->onPremiseBaseUrl($host, $apiTenant);

        // Schritt 2: GET /api/eazybusiness/authentication/{registrationId}
        try {
            $response = Http::connectTimeout(10)
                ->timeout(30)
                ->withOptions(['verify' => false])
                ->withHeaders([
                    'api-version' => '2.0',
                    'x-challengecode' => self::ONPREMISE_CHALLENGE,
                ])
                ->get("{$baseUrl}/authentication/" . rawurlencode($registrationId));
        } catch (ConnectionException $e) {
            throw new \RuntimeException("JTL-Wawi unter {$baseUrl} nicht erreichbar: {$e->getMessage()}", previous: $e);
        }

        if ($response->failed()) {
            $statusCode = $response->status();
            $body = mb_strimwidth($response->body(), 0, 500, '...');
            throw new \RuntimeException("JTL-Wawi Bestätigung fehlgeschlagen an {$baseUrl}/authentication (HTTP {$statusCode}): {$body}");
        }

        $data = $response->json();
        $apiKey = $data['Token']['ApiKey'] ?? $data['token']['apiKey'] ?? $data['token']['ApiKey'] ?? null;

        if (!$apiKey) {
            throw new \RuntimeException('JTL-Wawi hat keinen API-Key zurückgegeben: ' . json_encode($data));
        }

        $this->tenant->update([
            'jtl_api_host' => preg_replace('#/api/[^/]+/?$#', '', rtrim($host, '/')),
            'jtl_api_tenant' => $apiTenant,
            'jtl_api_key'  => $apiKey,
        ]);

        $this->mode = 'onpremise';

        return $apiKey;
    }

    // ── Token austauschen ──────────────────────────────────────

    public function exchangeApiKeyForToken(string $apiKey): array
    {
        $response = Http::post(self::CLOUD_AUTH_URL . '/oauth2/token', [
            'grant_type' => 'api_key',
            'client_id'  => $apiKey,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('JTL API Key exchange failed: ' . $response->body());
        }

        $data = $response->json();

        $this->tenant->update([
            'jtl_api_token'            => $data['access_token'],
            'jtl_api_refresh_token'    => $data['refresh_token'] ?? null,
            'jtl_api_token_expires_at' => now()->addSeconds($data['expires_in'] ?? 3600),
        ]);

        return $data;
    }

    public function exchangeCloudCredentialsForToken(): array
    {
        $clientId     = $this->tenant->jtl_cloud_client_id;
        $clientSecret = $this->tenant->jtl_cloud_client_secret;

        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . base64_encode("$clientId:$clientSecret"),
        ])->post(self::CLOUD_AUTH_URL . '/oauth2/token', [
            'grant_type' => 'client_credentials',
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('JTL Cloud auth failed: ' . $response->body());
        }

        $data = $response->json();

        $this->tenant->update([
            'jtl_api_token'            => $data['access_token'],
            'jtl_api_refresh_token'    => null,
            'jtl_api_token_expires_at' => now()->addSeconds($data['expires_in'] ?? 3600),
        ]);

        return $data;
    }

    public function refreshAccessToken(): array
    {
        if ($this->mode === 'cloud') {
            return $this->exchangeCloudCredentialsForToken();
        }

        if (empty($this->tenant->jtl_api_refresh_token)) {
            throw new \RuntimeException('No refresh token available. Re-authenticate with JTL-Wawi.');
        }

        $response = Http::post(self::CLOUD_AUTH_URL . '/oauth2/token', [
            'grant_type'    => 'refresh_token',
            'refresh_token' => $this->tenant->jtl_api_refresh_token,
            'client_id'     => $this->tenant->jtl_api_key,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('JTL token refresh failed: ' . $response->body());
        }

        $data = $response->json();

        $this->tenant->update([
            'jtl_api_token'            => $data['access_token'],
            'jtl_api_refresh_token'    => $data['refresh_token'] ?? $this->tenant->jtl_api_refresh_token,
            'jtl_api_token_expires_at' => now()->addSeconds($data['expires_in'] ?? 3600),
        ]);

        return $data;
    }

    // ── Token-Logik ───────────────────────────────────────────

    private function ensureToken(): void
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('JTL-Wawi API nicht konfiguriert.');
        }

        if ($this->mode === 'onpremise') {
            return;
        }

        if (!$this->isAuthenticated()) {
            $this->refreshAccessToken();
        }
    }

    // ── API-Anfragen ──────────────────────────────────────────

    public function callV2(string $method, string $endpoint, array $query = [], array $body = []): array
    {
        $method = strtoupper($method);

        if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            throw new \InvalidArgumentException("Nicht unterstützte HTTP-Methode: {$method}");
        }

        return $this->request($method, $endpoint, $query, $body);
    }

    private function request(string $method, string $endpoint, array $query = [], array $body = []): array
    {
        $this->ensureToken();

        $endpoint = '/' . ltrim($endpoint, '/');

        if ($this->mode === 'cloud' && !str_starts_with($endpoint, '/v2/')) {
            $endpoint = '/v2' . $endpoint;
        }

        if ($this->mode === 'onpremise' && str_starts_with($endpoint, '/v2/')) {
            $endpoint = substr($endpoint, 3);
        }

        $url = $this->getBaseUrl() . $endpoint;

        $headers = [
            'Accept' => 'application/json',
        ];

        if ($this->mode === 'onpremise') {
            $headers['Authorization']     = 'Wawi ' . $this->tenant->jtl_api_key;
            $headers['x-appid']           = self::ONPREMISE_APP_ID . '/' . self::ONPREMISE_APP_VERSION;
            $headers['x-appversion']      = self::ONPREMISE_APP_VERSION;
            $headers['api-version']       = '2.0';
            $headers['x-challengecode']   = self::ONPREMISE_CHALLENGE;
        } else {
            $headers['Authorization'] = 'Bearer ' . $this->tenant->jtl_api_token;
            $headers['x-tenant-id'] = $this->getTenantId();
        }

        $client = Http::withHeaders($headers)->withOptions(['verify' => false]);
        $response = $client->send($method, $url, [
            'query' => $query,
            'json' => $body,
        ]);

        if ($response->status() === 401 && $this->mode !== 'onpremise') {
            $this->refreshAccessToken();
            $headers['Authorization'] = 'Bearer ' . $this->tenant->jtl_api_token;
            $response = Http::withHeaders($headers)->withOptions(['verify' => false])->send($method, $url, [
                'query' => $query,
                'json' => $body,
            ]);
        }

        if ($response->failed()) {
            throw new \RuntimeException("JTL API error on {$endpoint}: " . $response->body());
        }

        return $response->json();
    }

    // ── Öffentliche API-Methoden ──────────────────────────────

    public function queryItems(int $page = 1, int $pageSize = 100, ?string $search = null): array
    {
        $params = [
            'pageNumber' => $page,
            'pageSize'   => $pageSize,
        ];
        if ($search) {
            $params['searchKeyWord'] = $search;
        }
        return $this->request('GET', '/items', $params);
    }

    public function queryStocks(int $page = 1, int $pageSize = 100, ?string $itemId = null): array
    {
        $params = [
            'pageNumber' => $page,
            'pageSize'   => $pageSize,
        ];
        if ($itemId) {
            $params['itemId'] = $itemId;
        }
        return $this->request('GET', '/stocks', $params);
    }

    public function querySalesOrders(int $page = 1, int $pageSize = 100, ?string $search = null, ?string $createdSince = null): array
    {
        $params = [
            'pageNumber' => $page,
            'pageSize'   => $pageSize,
        ];
        if ($search) {
            $params['externalOrderNumber'] = $search;
        }
        if ($createdSince) {
            $params['createdSince'] = $createdSince;
        }
        return $this->request('GET', '/sales-orders', $params);
    }

    public function queryReturns(int $page = 1, int $pageSize = 100): array
    {
        return $this->request('GET', '/returns', [
            'pageNumber' => $page,
            'pageSize'   => $pageSize,
        ]);
    }

    public function queryStocksByItem(string $itemId, int $page = 1, int $pageSize = 100): array
    {
        return $this->request('GET', '/stocks', [
            'itemId'     => $itemId,
            'pageNumber' => $page,
            'pageSize'   => $pageSize,
        ]);
    }

    public function updateStock(string $itemId, int $quantity): array
    {
        return $this->request('POST', '/stocks', [], [
            'itemId' => $itemId,
            'quantity' => $quantity,
        ]);
    }

    public function updateOrderStatus(string $orderId, string $status): array
    {
        return $this->request('PATCH', '/sales-orders/' . rawurlencode($orderId), [], [
            'status' => $status,
        ]);
    }

    public function queryPurchaseOrders(int $page = 1, int $pageSize = 100): array
    {
        return $this->request('GET', '/purchase-orders', [
            'pageNumber' => $page,
            'pageSize' => $pageSize,
        ]);
    }

    public function updatePurchaseOrderDeliveryDate(string $purchaseOrderId, string $deliveryDate): array
    {
        throw new \RuntimeException('Die JTL API v2 bietet keinen Endpunkt zum Ändern des Lieferdatums einer Lieferantenbestellung.');
    }
}
