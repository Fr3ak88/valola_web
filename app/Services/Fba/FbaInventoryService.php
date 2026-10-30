<?php

namespace App\Services\Fba;

use App\Models\Fba\AmazonAccount;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FbaInventoryService
{
    public function __construct(
        private readonly SpApiAuthService $auth
    ) {}

    private function getBaseUrl(AmazonAccount $account): string
    {
        return match($account->region) {
            'na' => 'https://sellingpartnerapi-na.amazon.com',
            'fe' => 'https://sellingpartnerapi-fe.amazon.com',
            default => 'https://sellingpartnerapi-eu.amazon.com',
        };
    }

    private function requestWithRetry(AmazonAccount $account, array $queryParams, int $maxRetries = 5): array
    {
        $backoffSeconds = 2;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            $token = $this->auth->getAccessToken($account);

            Log::info('FBA Inventory request started', [
                'tenant_id' => $account->tenant_id,
                'account_id' => $account->id,
                'attempt' => $attempt,
            ]);

            $resp = Http::timeout(30)->withHeaders([
                'x-amz-access-token' => $token,
                'Content-Type'       => 'application/json',
            ])->get($this->getBaseUrl($account) . '/fba/inventory/v1/summaries', $queryParams);

            if ($resp->status() === 429) {
                Log::warning("FBA Inventory 429 Rate-Limit, Versuch {$attempt}/{$maxRetries}, warte {$backoffSeconds}s");
                sleep($backoffSeconds);
                $backoffSeconds += 2;
                continue;
            }

            Log::info('FBA Inventory response received', [
                'tenant_id' => $account->tenant_id,
                'account_id' => $account->id,
                'http_code' => $resp->status(),
            ]);
            $resp->throw();
            return $resp->json();
        }

        throw new \RuntimeException("Amazon API Rate-Limit nach {$maxRetries} Versuchen nicht erholbar.");
    }

    /**
     * FBA Inventory Summaries abrufen (mit Pagination und optionalem Fortschritt-Callback).
     */
    public function getSummaries(AmazonAccount $account, array $options = [], ?callable $onProgress = null): array
    {
        $baseUrl = "{$this->getBaseUrl($account)}/fba/inventory/v1/summaries";

        $params = array_merge([
            'details'            => 'true',
            'granularityType'    => 'Marketplace',
            'granularityId'      => $account->marketplace_id,
            'marketplaceIds'     => $account->marketplace_id,
        ], $options);

        $allSummaries = [];
        $nextToken = null;
        $page = 0;

        do {
            $queryParams = $params;
            if ($nextToken) {
                $queryParams['nextToken'] = $nextToken;
            }

            $fullResponse = $this->requestWithRetry($account, $queryParams);

            $page++;
            $summaries = $fullResponse['payload']['inventorySummaries'] ?? [];
            $allSummaries = array_merge($allSummaries, $summaries);

            $nextToken = $fullResponse['pagination']['nextToken'] ?? null;

            if ($onProgress) {
                $onProgress($page, count($allSummaries), $nextToken !== null);
            }

            if ($nextToken) {
                usleep(500000);
            }

            Log::info("FBA Inventory Seite {$page}: " . count($summaries) . " SKUs (gesamt: " . count($allSummaries) . ")");

        } while ($nextToken);

        Log::info("FBA Inventory abgeschlossen: " . count($allSummaries) . " SKUs für Account {$account->name}");

        return $allSummaries;
    }

    /**
     * Einzelnen SKU-Summary abrufen.
     */
    public function getSummaryBySku(AmazonAccount $account, string $sellerSku): ?array
    {
        $summaries = $this->getSummaries($account, [
            'sellerSkus' => [$sellerSku],
        ]);

        return collect($summaries)->first() ?? null;
    }
}
