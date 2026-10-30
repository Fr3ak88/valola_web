<?php

namespace App\Services\Fba;

use App\Models\Fba\FbaShipment;
use App\Models\Fba\FbaShipmentTransportationOption;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FbaLabelStorageService
{
    private SpApiAuthService $auth;

    public function __construct(SpApiAuthService $auth)
    {
        $this->auth = $auth;
    }

    public function downloadAndStore(FbaShipment $shipment): array
    {
        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = [
            'x-amz-access-token' => $token,
            'Accept' => 'application/json',
        ];

        $planId = $shipment->inbound_plan_id;
        $tenantId = $shipment->amazonAccount->tenant_id ?? 'default';
        $baseDir = storage_path("app/tenant_{$tenantId}/fba_labels/{$planId}");

        if (! is_dir($baseDir)) {
            mkdir($baseDir, 0755, true);
        }

        $shipment->load('cartons');

        $results = [];

        foreach ($shipment->splits as $split) {
            $confirmationId = $split->shipment_confirmation_id;

            if (blank($confirmationId)) {
                Log::warning('Keine shipment_confirmation_id', ['splitId' => $split->id]);
                continue;
            }

            $transportOption = FbaShipmentTransportationOption::where('fba_shipment_id', $shipment->id)
                ->where('amazon_shipment_id', $split->amazon_shipment_id)
                ->whereNotNull('confirmed_at')
                ->first();

            $carrierCode = $transportOption->carrier_id ?? 'UNKNOWN';
            $pageType = match ($carrierCode) {
                'DHLEX' => 'PackageLabel_Thermal_No_Carrier_Rotation',
                'UPS' => 'PackageLabel_Letter_2',
                default => 'PackageLabel_A4_2',
            };

            $cartonIds = $shipment->cartons
                ->pluck('amazon_box_id')
                ->filter()
                ->values()
                ->all();

            Log::info('Labels Request', [
                'confirmationId' => $confirmationId,
                'carrierCode' => $carrierCode,
                'pageType' => $pageType,
                'cartonIds' => $cartonIds,
            ]);

            if ($cartonIds === []) {
                Log::warning('Keine Karton-IDs für Split', ['splitId' => $split->id]);
                continue;
            }

            $url = "https://sellingpartnerapi-eu.amazon.com/fba/inbound/v0/shipments/"
                .rawurlencode($confirmationId).'/labels';

            $resp = Http::withHeaders($headers)
                ->get($url, [
                    'PageType' => $pageType,
                    'LabelType' => 'UNIQUE',
                    'PackageLabelsToPrint' => implode(',', $cartonIds),
                ]);

            $this->logResponse('Labels v0', $resp, [
                'confirmationId' => $confirmationId,
                'url' => $url,
                'cartonIds' => $cartonIds,
            ]);

            if (! $resp->successful()) {
                Log::warning('Label-Download fehlgeschlagen', [
                    'splitId' => $split->id,
                    'confirmationId' => $confirmationId,
                    'status' => $resp->status(),
                    'body' => $resp->body(),
                ]);
                continue;
            }

            $downloadUrl = $resp->json('payload.DownloadURL');

            if (blank($downloadUrl)) {
                Log::warning('Keine DownloadURL in Response', [
                    'splitId' => $split->id,
                    'confirmationId' => $confirmationId,
                    'body' => $resp->json(),
                ]);
                continue;
            }

            $pdfResp = Http::withHeaders(['Accept' => 'application/pdf'])
                ->get($downloadUrl);

            if (! $pdfResp->successful()) {
                Log::warning('PDF-Download fehlgeschlagen', [
                    'splitId' => $split->id,
                    'confirmationId' => $confirmationId,
                    'status' => $pdfResp->status(),
                ]);
                continue;
            }

            $filename = Str::slug($confirmationId).'_'.date('Ymd_His').'.pdf';
            $relativePath = "tenant_{$tenantId}/fba_labels/{$planId}/{$filename}";
            $absolutePath = storage_path('app/'.$relativePath);

            file_put_contents($absolutePath, $pdfResp->body());

            $split->update([
                'label_path' => $relativePath,
                'label_filename' => $filename,
            ]);

            $results[] = [
                'shipment_id' => $split->amazon_shipment_id,
                'shipment_confirmation_id' => $confirmationId,
                'filename' => $filename,
                'path' => $relativePath,
                'download_url' => "/fba-shipments/{$shipment->id}/labels/{$filename}",
            ];

            Log::info('Label gespeichert', [
                'splitId' => $split->id,
                'confirmationId' => $confirmationId,
                'path' => $relativePath,
            ]);
        }

        if ($results) {
            $shipment->update([
                'status' => FbaShipment::STATUS_LABEL_READY,
                'error_message' => null,
            ]);
        }

        return $results;
    }

    private function logResponse(string $label, $resp, array $context = []): void
    {
        Log::info($label, array_merge($context, [
            'status' => $resp->status(),
            'body' => $resp->body(),
        ]));
    }
}
