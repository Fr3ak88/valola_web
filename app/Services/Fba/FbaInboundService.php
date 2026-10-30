<?php

namespace App\Services\Fba;

use App\Models\Fba\AmazonAccount;
use App\Models\Fba\FbaInboundSplit;
use App\Models\Fba\FbaShipment;
use App\Models\Fba\FbaShipmentCarton;
use App\Models\Fba\FbaShipmentPallet;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FbaInboundService implements FbaInboundServiceInterface
{
    private string $baseUrl = 'https://sellingpartnerapi-eu.amazon.com';

    public function __construct(
        private readonly SpApiAuthService $auth,
    ) {}

    public function createInboundPlan(FbaShipment $shipment): void
    {
        $shipment->refresh();

        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);

        $this->executeFullWorkflow($shipment, $token, $headers);
    }

    private function executeFullWorkflow(
        FbaShipment $shipment,
        string $token,
        array $headers,
    ): void {
        $shipment->update([
            'status' => FbaShipment::STATUS_PLAN_CREATING,
            'error_message' => null,
        ]);

        $items = $this->buildItems($shipment);

        $payload = [
            'destinationMarketplaces' => [$shipment->marketplace_id],
            'labelType' => $shipment->packaging_type === 'ltl' ? 'PALLET' : 'ITEM',
            'sourceAddress' => [
                'name' => $shipment->ship_from_name
                    ?? $shipment->amazonAccount->tenant->name
                    ?? 'FBA Händler',
                'addressLine1' => $shipment->ship_from_address ?? '',
                'city' => $shipment->ship_from_city ?? '',
                'countryCode' => $shipment->ship_from_country ?? 'DE',
                'postalCode' => $shipment->ship_from_zip ?? '',
                'phoneNumber' => $shipment->ship_from_phone ?? '',
            ],
            'contactInformation' => [
                'name' => $shipment->ship_from_name
                    ?? $shipment->amazonAccount->tenant->name
                    ?? 'FBA Händler',
                'phoneNumber' => $shipment->ship_from_phone ?? '',
            ],
            'items' => $items,
        ];

        $resp = Http::withHeaders($headers)
            ->post("{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans", $payload);

        $this->logResponse('Amazon inboundPlans Request', $resp, [
            'payload' => $payload,
        ]);

        if ($resp->failed()) {
            $error = $resp->json('errors.0', []);
            $errorCode = (string) ($error['code'] ?? '');
            $errorMessage = (string) ($error['message'] ?? '');

            if (stripos($errorCode, 'prep') !== false || stripos($errorMessage, 'prep') !== false) {
                Log::warning('Amazon lehnt Prep-Owner ab, retry mit NONE');

                $payload['items'] = $this->buildItems($shipment, skipPrep: true);
                $resp = Http::withHeaders($headers)
                    ->post("{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans", $payload);
            }

            if ($resp->failed()) {
                $error = $resp->json('errors.0', []);
                $errorCode = (string) ($error['code'] ?? '');
                $errorMessage = (string) ($error['message'] ?? '');

                if (stripos($errorCode, 'label') !== false || stripos($errorMessage, 'label') !== false) {
                    Log::warning('Amazon lehnt Label-Owner ab, retry mit NONE');

                    $payload['items'] = $this->buildItems(
                        $shipment,
                        skipPrep: true,
                        skipLabel: true,
                    );

                    $resp = Http::withHeaders($headers)
                        ->post("{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans", $payload);
                }
            }
        }

        $resp->throw();

        $planId = $resp->json('inboundPlanId');
        $operationId = $resp->json('operationId');

        if (! $planId || ! $operationId) {
            throw new \RuntimeException(
                'Amazon hat keine inboundPlanId oder operationId geliefert.'
            );
        }

        $shipment->update([
            'inbound_plan_id' => $planId,
        ]);

        Log::info("FBA Inbound Plan erstellt: {$planId}", [
            'operationId' => $operationId,
        ]);

        $this->pollOperation($token, $operationId);

        Log::info('Schritt 3: Packing Options generieren');

        $packingResp = Http::withHeaders($headers)
            ->post("{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/packingOptions");

        $this->logResponse('Packing Options POST', $packingResp);

        if ($packingResp->successful()) {
            $packingOpId = $packingResp->json('operationId');

            if ($packingOpId) {
                $this->pollOperation($token, $packingOpId);
            }

            Log::info('Schritt 4: Packing Options auflisten');

            $packingListResp = Http::withHeaders($headers)
                ->get("{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/packingOptions");

            $this->logResponse('Packing Options GET', $packingListResp);

            if ($packingListResp->successful()) {
                $packingOptions = $packingListResp->json('packingOptions', []);

                $bestPacking = collect($packingOptions)->first();

                if ($bestPacking && ! empty($bestPacking['packingOptionId'])) {
                    $packingOptionId = $bestPacking['packingOptionId'];
                    $packingGroups = $bestPacking['packingGroups'] ?? [];

                    Log::info('Schritt 5: Packing Option bestätigen', [
                        'packingOptionId' => $packingOptionId,
                        'packingGroups' => $packingGroups,
                    ]);

                    $confirmPackingResp = Http::withHeaders($headers)
                        ->post(
                            "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/packingOptions/{$packingOptionId}/confirmation",
                        );

                    $this->logResponse('Confirm Packing Option POST', $confirmPackingResp);

                    if ($confirmPackingResp->successful()) {
                        $confirmPackingOpId = $confirmPackingResp->json('operationId');

                        if ($confirmPackingOpId) {
                            $this->pollOperation($token, $confirmPackingOpId);
                        }

                        Log::info('Packing Option bestätigt', [
                            'packingOptionId' => $packingOptionId,
                        ]);

                        if (! empty($packingGroups)) {
                            Log::info('Schritt 6: setPackingInformation mit PackingGroups');

                            $this->setPackingInformationWithGroups(
                                $shipment,
                                $planId,
                                $token,
                                $headers,
                                $packingGroups,
                            );
                        }
                    } else {
                        Log::warning('Packing Option Bestätigung fehlgeschlagen', [
                            'status' => $confirmPackingResp->status(),
                            'body' => $confirmPackingResp->body(),
                        ]);
                    }
                }
            }
        } else {
            Log::warning('Packing Options fehlgeschlagen, fahre mit Placement fort', [
                'status' => $packingResp->status(),
            ]);
        }

        Log::info('Schritt 7: Placement Options POST');

        $resp = Http::withHeaders($headers)
            ->post(
                "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/placementOptions",
                ['shipmentIds' => []],
            );

        $this->logResponse('Placement Options POST Response', $resp);
        $resp->throw();

        $placementOperationId = $resp->json('operationId');

        if ($placementOperationId) {
            $this->pollOperation($token, $placementOperationId);
        }

        Log::info('Schritt 7: Placement Options GET');

        $resp = Http::withHeaders($headers)
            ->get(
                "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/placementOptions"
            );

        $this->logResponse('Placement Options GET Response', $resp);
        $resp->throw();

        $placementOptions = $resp->json('placementOptions', []);
        $bestPlacement = collect($placementOptions)->first();

        if (! $bestPlacement) {
            $shipment->update([
                'status' => FbaShipment::STATUS_PLAN_READY,
            ]);

            Log::warning("Keine Placement Options gefunden — Plan {$planId} auf plan_ready gesetzt");

            return;
        }

        $placementId = $bestPlacement['placementOptionId'] ?? null;
        $shipmentIds = array_values(array_filter(
            $bestPlacement['shipmentIds'] ?? [],
            static fn ($id) => is_string($id) && $id !== '',
        ));

        if (! $placementId || empty($shipmentIds)) {
            throw new \RuntimeException(
                'Placement Option enthält keine placementOptionId oder shipmentIds.'
            );
        }

        $shipment->update([
            'placement_option_id' => $placementId,
            'shipment_ids' => $shipmentIds,
        ]);

        Log::info('Placement Option gespeichert', [
            'placementOptionId' => $placementId,
            'shipmentIds' => $shipmentIds,
        ]);

        foreach ($shipmentIds as $amazonShipmentId) {
            FbaInboundSplit::updateOrCreate(
                [
                    'fba_shipment_id' => $shipment->id,
                    'amazon_shipment_id' => $amazonShipmentId,
                ],
                [
                    'fulfillment_center_id' => '–',
                    'destination_address' => '–',
                    'status' => 'working',
                ],
            );
        }

        $shipmentResponse = Http::withHeaders($headers)
            ->get(
                "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/shipments"
            );

        $this->logResponse('Shipments GET Response', $shipmentResponse);

        if ($shipmentResponse->successful()) {
            foreach ($shipmentResponse->json('shipments', []) as $apiShipment) {
                $amazonShipmentId = $apiShipment['shipmentId'] ?? null;

                if (! $amazonShipmentId) {
                    continue;
                }

                FbaInboundSplit::where('fba_shipment_id', $shipment->id)
                    ->where('amazon_shipment_id', $amazonShipmentId)
                    ->update([
                        'shipment_confirmation_id' => $apiShipment['shipmentConfirmationId'] ?? null,
                        'fulfillment_center_id' => $apiShipment['destination']['warehouseId'] ?? '–',
                        'destination_address' => $apiShipment['destination']['address']['city'] ?? '–',
                        'status' => $apiShipment['status'] ?? 'working',
                    ]);
            }
        } elseif ($shipmentResponse->status() !== 403) {
            throw new \RuntimeException(
                "Shipments GET fehlgeschlagen ({$shipmentResponse->status()}): "
                .$shipmentResponse->body()
            );
        } else {
            Log::warning('Shipments GET wurde mit 403 abgelehnt; Placement-Daten werden verwendet.');
        }

        $shipment->update([
            'status' => FbaShipment::STATUS_PLAN_READY,
            'shipment_ids' => $shipmentIds,
        ]);

        Log::info("FBA Inbound Plan komplett: {$planId} — Splits: ".count($shipmentIds));
    }

    private function buildItems(
        FbaShipment $shipment,
        bool $skipPrep = false,
        bool $skipLabel = false,
    ): array {
        return $shipment->items->map(function ($item) use ($skipPrep, $skipLabel) {
            return [
                'msku' => $item->sku,
                'quantity' => $item->quantity,
                'prepOwner' => ! $skipPrep && $item->prep_owner
                    ? $item->prep_owner
                    : 'NONE',
                'labelOwner' => ! $skipLabel && $item->label_owner
                    ? $item->label_owner
                    : 'NONE',
            ];
        })->values()->toArray();
    }

    public function submitCartonContent(
        FbaShipment $shipment,
        string $token,
        string $planId,
        array $headers,
    ): void {
        $cartons = $shipment->cartons()->get();

        if ($cartons->isEmpty()) {
            return;
        }

        $cartonData = $cartons->map(function (FbaShipmentCarton $carton) {
            $cartonItem = [
                'cartonId' => $carton->carton_id,
                'cartonReferenceInformation' => [
                    'sellerHandle' => $carton->carton_id,
                ],
            ];

            if ($carton->weight_value) {
                $cartonItem['weight'] = [
                    'value' => $carton->weight_value,
                    'unit' => $carton->weight_unit === 'KG' ? 'KILOGRAMS' : 'POUNDS',
                ];
            }

            if ($carton->length && $carton->width && $carton->height) {
                $cartonItem['dimensions'] = [
                    'length' => $carton->length,
                    'width' => $carton->width,
                    'height' => $carton->height,
                    'unit' => $carton->dimension_unit === 'CM' ? 'CENTIMETER' : 'INCHES',
                ];
            }

            $cartonItem['contents'] = collect($carton->contents ?? [])
                ->map(fn ($content) => [
                    'msku' => $content['sku'],
                    'quantity' => $content['quantity'],
                ])
                ->values()
                ->toArray();

            return $cartonItem;
        })->values()->toArray();

        Http::withHeaders($headers)
            ->post(
                "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/cartonContentInformation",
                ['cartonContentInformationList' => $cartonData],
            )
            ->throw();

        $this->poll($token, $planId);

        Log::info('Carton-Content eingereicht', [
            'planId' => $planId,
            'cartons' => count($cartonData),
        ]);
    }

    public function setPackingInformation(FbaShipment $shipment): void
    {
        $shipment->refresh();

        if (! $shipment->inbound_plan_id) {
            return;
        }

        $cartons = $shipment->cartons()->get();

        if ($cartons->isEmpty()) {
            Log::info('Keine Cartons vorhanden — setPackingInformation übersprungen', [
                'shipment_id' => $shipment->id,
            ]);

            return;
        }

        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);
        $planId = $shipment->inbound_plan_id;

        $groupings = $this->buildPackageGroupingsWithShipmentIds($shipment, $cartons);

        $this->sendPackingInformation($planId, $token, $headers, $groupings, $cartons->count());
    }

    private function setPackingInformationWithGroups(
        FbaShipment $shipment,
        string $planId,
        string $token,
        array $headers,
        array $packingGroups,
    ): void {
        $cartons = $shipment->cartons()->get();

        if ($cartons->isEmpty()) {
            Log::info('Keine Cartons vorhanden — setPackingInformationWithGroups übersprungen', [
                'shipment_id' => $shipment->id,
            ]);

            return;
        }

        $cartonsArray = $cartons->values();
        $totalGroups = count($packingGroups);

        if ($totalGroups > 1 && $cartonsArray->count() > 1) {
            throw new \RuntimeException(
                'Mehrere Packing Groups benötigen eine eindeutige Karton-Zuordnung. '
                .'Bitte zuerst fba_shipment_cartons.amazon_shipment_id setzen.'
            );
        }

        $groupings = collect($packingGroups)->map(function ($packingGroupId) use ($cartonsArray, $totalGroups, $packingGroups) {
            $groupCartons = $cartonsArray->filter(
                fn (FbaShipmentCarton $carton, int $index) => ($index % $totalGroups) === array_search($packingGroupId, $packingGroups)
            );

            if ($groupCartons->isEmpty() && $cartonsArray->isNotEmpty()) {
                $groupCartons = $cartonsArray;
            }

            $boxes = $groupCartons->map(function (FbaShipmentCarton $carton) {
                return $this->buildBoxInput($carton);
            })->values()->toArray();

            return [
                'packingGroupId' => $packingGroupId,
                'boxes' => $boxes,
            ];
        })->values()->toArray();

        $this->sendPackingInformation($planId, $token, $headers, $groupings, $cartons->count());
    }

    private function buildPackageGroupingsWithShipmentIds(FbaShipment $shipment, $cartons): array
    {
        if (empty($shipment->shipment_ids)) {
            return [];
        }

        $cartonsArray = $cartons->values();
        $totalShipments = count($shipment->shipment_ids);
        $shipmentIds = $shipment->shipment_ids;

        if ($totalShipments > 1 && $cartonsArray->count() > 1) {
            throw new \RuntimeException(
                'Mehrere Amazon-Shipments benötigen eine eindeutige Karton-Zuordnung. '
                .'Bitte zuerst fba_shipment_cartons.amazon_shipment_id setzen.'
            );
        }

        return collect($shipmentIds)->map(function ($amazonShipmentId) use ($cartonsArray, $totalShipments, $shipmentIds) {
            $shipmentCartons = $cartonsArray->filter(
                fn (FbaShipmentCarton $carton, int $index) => ($index % $totalShipments) === array_search($amazonShipmentId, $shipmentIds)
            );

            if ($shipmentCartons->isEmpty() && $cartonsArray->isNotEmpty()) {
                $shipmentCartons = $cartonsArray;
            }

            $boxes = $shipmentCartons->map(function (FbaShipmentCarton $carton) {
                return $this->buildBoxInput($carton);
            })->values()->toArray();

            return [
                'shipmentId' => $amazonShipmentId,
                'boxes' => $boxes,
            ];
        })->values()->toArray();
    }

    private function buildBoxInput(FbaShipmentCarton $carton): array
    {
        $box = [
            'contentInformationSource' => 'BOX_CONTENT_PROVIDED',
            'quantity' => 1,
            'weight' => [
                'unit' => $carton->weight_unit === 'KG' ? 'KG' : 'LB',
                'value' => (float) ($carton->weight_value ?? 1),
            ],
            'dimensions' => [
                'unitOfMeasurement' => $carton->dimension_unit === 'CM' ? 'CM' : 'IN',
                'length' => (float) ($carton->length ?? 30),
                'width' => (float) ($carton->width ?? 20),
                'height' => (float) ($carton->height ?? 15),
            ],
        ];

        if (! empty($carton->contents)) {
            $box['items'] = collect($carton->contents)->map(fn ($c) => [
                'msku' => $c['sku'],
                'quantity' => (int) $c['quantity'],
                'prepOwner' => 'NONE',
                'labelOwner' => 'NONE',
            ])->values()->toArray();
        }

        return $box;
    }

    private function sendPackingInformation(
        string $planId,
        string $token,
        array $headers,
        array $groupings,
        int $cartonCount,
    ): void {
        if (empty($groupings)) {
            return;
        }

        $payload = [
            'packageGroupings' => $groupings,
        ];

        $resp = Http::withHeaders($headers)
            ->post(
                "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/packingInformation",
                $payload,
            );

        $this->logResponse('setPackingInformation POST', $resp, [
            'planId' => $planId,
            'payload' => $payload,
        ]);

        if ($resp->successful()) {
            $operationId = $resp->json('operationId');

            if ($operationId) {
                $this->pollOperation($token, $operationId);
            }

            Log::info('setPackingInformation erfolgreich', [
                'planId' => $planId,
                'cartons' => $cartonCount,
            ]);
        } else {
            $body = $resp->body();
            $status = $resp->status();
            $lowerBody = strtolower($body);

            $alreadySet =
                str_contains($lowerBody, 'already set')
                || str_contains($lowerBody, 'already exists')
                || str_contains($lowerBody, 'already confirmed');

            if ($alreadySet) {
                Log::info('setPackingInformation war bereits gesetzt', [
                    'planId' => $planId,
                ]);
            } else {
                Log::warning('setPackingInformation fehlgeschlagen', [
                    'planId' => $planId,
                    'status' => $status,
                    'body' => $body,
                ]);
            }
        }
    }

    public function confirmPlacementOption(FbaShipment $shipment): void
    {
        $shipment->refresh();

        if (! $shipment->inbound_plan_id || ! $shipment->placement_option_id) {
            throw new \RuntimeException(
                "Kein Inbound-Plan oder keine Placement Option für FBA-Shipment {$shipment->id} vorhanden."
            );
        }

        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);
        $planId = $shipment->inbound_plan_id;

        Log::info('Placement Option bestätigen', [
            'shipment_id' => $shipment->id,
            'planId' => $planId,
            'placementOptionId' => $shipment->placement_option_id,
        ]);

        $confirmationUrl =
            "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/"
            ."{$planId}/placementOptions/{$shipment->placement_option_id}/confirmation";

        $confirmationResponse = Http::withHeaders($headers)
            ->post($confirmationUrl);

        $this->logResponse('Placement Confirmation Response', $confirmationResponse, [
            'url' => $confirmationUrl,
            'planId' => $planId,
            'placementOptionId' => $shipment->placement_option_id,
        ]);

        if ($confirmationResponse->successful()) {
            $operationId = $confirmationResponse->json('operationId');

            if ($operationId) {
                $this->pollOperation($token, $operationId);
            }

            $shipment->update([
                'status' => FbaShipment::STATUS_PLACEMENT_CONFIRMED,
                'placement_confirmed_at' => now(),
            ]);
        } else {
            $body = $confirmationResponse->body();
            $status = $confirmationResponse->status();
            $lowerBody = strtolower($body);

            $alreadyConfirmed =
                $status === 409
                || (
                    $status === 400
                    && str_contains($lowerBody, 'placement option is already confirmed')
                );

            if ($alreadyConfirmed) {
                Log::warning('Placement Option war bereits bestätigt; fahre fort', [
                    'planId' => $planId,
                    'placementOptionId' => $shipment->placement_option_id,
                    'status' => $status,
                    'body' => $body,
                ]);
            } else {
                throw new \RuntimeException(
                    "Placement Confirmation fehlgeschlagen ({$status}): "
                    .$body
                );
            }
        }
    }

    public function register(FbaShipment $shipment): void
    {
        $shipment->refresh();

        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);
        $planId = $shipment->inbound_plan_id;

        if (! $planId) {
            throw new \RuntimeException(
                "Kein Inbound-Plan für FBA-Shipment {$shipment->id} vorhanden."
            );
        }

        if (! $shipment->placement_option_id) {
            throw new \RuntimeException(
                "Keine Placement Option für FBA-Shipment {$shipment->id} vorhanden."
            );
        }

        if (
            $shipment->status !== FbaShipment::STATUS_PLACEMENT_CONFIRMED
            && $shipment->status !== FbaShipment::STATUS_TRANSPORTATION_CONFIRMED
        ) {
            $this->confirmPlacementOption($shipment);
            $shipment->refresh();
        }

        $shipmentIds = $shipment->shipment_ids;

        if (empty($shipmentIds)) {
            throw new \RuntimeException(
                'Placement ist laut Amazon bestätigt, aber es wurden keine shipment_ids gespeichert.'
            );
        }

        if (! is_array($shipmentIds)) {
            $shipmentIds = json_decode($shipmentIds ?: '[]', true);
        }

        $shipmentIds = array_values(array_filter(
            $shipmentIds,
            static fn ($id) => is_string($id) && $id !== '',
        ));

        if (empty($shipmentIds)) {
            throw new \RuntimeException(
                "Keine Amazon-Shipment-ID für FBA-Shipment {$shipment->id} vorhanden."
            );
        }

        foreach ($shipmentIds as $amazonShipmentId) {
            $trackingItems = $this->buildTrackingItems($shipment);

            if (empty($trackingItems)) {
                throw new \RuntimeException(
                    "Keine Kartons oder Paletten für Shipment {$amazonShipmentId} vorhanden."
                );
            }

            $trackingData = [
                'trackingDetails' => [
                    'spTrackingDetail' => [
                        'trackingItems' => $trackingItems,
                    ],
                ],
            ];

            $url =
                "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/"
                ."{$planId}/shipments/{$amazonShipmentId}/trackingDetails";

            Log::info('FBA Shipment Registration Request', [
                'localShipmentId' => $shipment->id,
                'inboundPlanId' => $planId,
                'amazonShipmentId' => $amazonShipmentId,
                'url' => $url,
                'payload' => $trackingData,
            ]);

            $response = Http::withHeaders($headers)
                ->put($url, $trackingData);

            $this->logResponse('FBA Shipment Registration Response', $response, [
                'amazonShipmentId' => $amazonShipmentId,
            ]);

            if ($response->successful()) {
                FbaInboundSplit::where('fba_shipment_id', $shipment->id)
                    ->where('amazon_shipment_id', $amazonShipmentId)
                    ->update(['status' => 'registered']);
            } else {
                $body = $response->body();
                $lowerBody = strtolower($body);

                $isPcpIssue =
                    str_contains($lowerBody, 'non-pcp transportation option')
                    || str_contains($lowerBody, 'confirmed a non-pcp')
                    || str_contains($lowerBody, 'updatingshipmenttrackingdetail');

                if ($isPcpIssue) {
                    Log::warning('Tracking-Details übersprungen (PCP)', [
                        'amazonShipmentId' => $amazonShipmentId,
                        'body' => $body,
                    ]);

                    FbaInboundSplit::where('fba_shipment_id', $shipment->id)
                        ->where('amazon_shipment_id', $amazonShipmentId)
                        ->update(['status' => 'registered']);
                } else {
                    throw new \RuntimeException(
                        "Tracking-Details fehlgeschlagen ({$response->status()}): "
                        .$body
                    );
                }
            }
        }

        $shipment->update([
            'status' => FbaShipment::STATUS_REGISTERED,
            'error_message' => null,
        ]);

        Log::info('FBA Shipment registriert', [
            'planId' => $planId,
            'shipmentIds' => $shipmentIds,
        ]);
    }

    private function buildTrackingItems(FbaShipment $shipment): array
    {
        $items = [];

        if ($shipment->packaging_type === 'ltl' && $shipment->pallets()->count() > 0) {
            foreach ($shipment->pallets as $pallet) {
                $items[] = [
                    'packageReferenceInformation' => [
                        'sellerHandle' => $pallet->pallet_id,
                        'amazonHandle' => null,
                    ],
                ];
            }
        } else {
            foreach ($shipment->cartons as $carton) {
                $items[] = [
                    'packageReferenceInformation' => [
                        'sellerHandle' => $carton->carton_id,
                        'amazonHandle' => null,
                    ],
                ];
            }
        }

        return $items;
    }

    public function cancelPlan(FbaShipment $shipment): void
    {
        $shipment->refresh();

        if ($shipment->inbound_plan_id) {
            $this->cancelInboundPlan($shipment->inbound_plan_id, $shipment);
        }

        $shipment->update(['status' => 'cancelled']);
        $shipment->splits()->update(['status' => 'cancelled']);

        Log::info("FBA Shipment {$shipment->id} storniert (Plan {$shipment->inbound_plan_id})");
    }

    public function cancelInboundPlan(string $planId, FbaShipment $shipment): void
    {
        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);

        $resp = Http::withHeaders($headers)
            ->put("{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/cancellation");

        $this->logResponse('Cancel Inbound Plan PUT', $resp, [
            'planId' => $planId,
        ]);

        if ($resp->successful()) {
            $operationId = $resp->json('operationId');

            if ($operationId) {
                $this->pollOperation($token, $operationId);
            }

            Log::info("Amazon Inbound Plan {$planId} erfolgreich storniert");
        } else {
            $body = $resp->body();
            $status = $resp->status();
            $lowerBody = strtolower($body);

            $alreadyVoided =
                $status === 409
                || (
                    $status === 400
                    && (
                        str_contains($lowerBody, 'already voided')
                        || str_contains($lowerBody, 'already cancelled')
                        || str_contains($lowerBody, 'plan is already in voided status')
                    )
                );

            if ($alreadyVoided) {
                Log::info("Amazon Inbound Plan {$planId} war bereits storniert", [
                    'status' => $status,
                ]);
            } else {
                throw new \RuntimeException(
                    "Amazon Inbound Plan Stornierung fehlgeschlagen ({$status}): {$body}"
                );
            }
        }
    }

    public function listInboundPlans(string $marketplaceId, array $filters = []): array
    {
        $account = AmazonAccount::where('marketplace_id', $marketplaceId)
            ->where('tenant_id', Auth::user()->tenant_id)
            ->firstOrFail();

        $token = $this->auth->getAccessToken($account);
        $headers = $this->headers($token);

        $params = array_merge([
            'marketplaceIds' => $marketplaceId,
        ], $filters);

        $resp = Http::withHeaders($headers)
            ->get("{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans", $params);

        $resp->throw();

        return $resp->json('inboundPlans', []);
    }

    public function getInboundPlan(string $planId): array
    {
        $shipment = FbaShipment::where('inbound_plan_id', $planId)->first();

        if (! $shipment || ! $shipment->amazonAccount) {
            throw new \RuntimeException(
                "Kein gültiges FbaShipment oder AmazonAccount für Plan {$planId} gefunden."
            );
        }

        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);

        $resp = Http::withHeaders($headers)
            ->get("{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}");

        $resp->throw();

        return $resp->json();
    }

    public function listShipmentItems(string $planId, string $shipmentId): array
    {
        $shipment = FbaShipment::where('inbound_plan_id', $planId)->first();

        if (! $shipment || ! $shipment->amazonAccount) {
            throw new \RuntimeException(
                "Kein gültiges FbaShipment oder AmazonAccount für Plan {$planId} gefunden."
            );
        }

        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);

        $resp = Http::withHeaders($headers)
            ->get(
                "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/"
                ."{$planId}/shipments/{$shipmentId}/items"
            );

        $resp->throw();

        return $resp->json('items', []);
    }

    public function updateShipmentName(string $planId, string $shipmentId, string $name): void
    {
        $shipment = FbaShipment::where('inbound_plan_id', $planId)->first();

        if (! $shipment || ! $shipment->amazonAccount) {
            throw new \RuntimeException(
                "Kein gültiges FbaShipment oder AmazonAccount für Plan {$planId} gefunden."
            );
        }

        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);

        $resp = Http::withHeaders($headers)
            ->patch(
                "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/"
                ."{$planId}/shipments/{$shipmentId}",
                ['name' => $name],
            );

        $resp->throw();

        $operationId = $resp->json('operationId');

        if ($operationId) {
            $this->pollOperation($token, $operationId);
        }

        Log::info("Shipment-Name aktualisiert: {$shipmentId} -> {$name}");
    }

    public function generateTransportationOptions(FbaShipment $shipment): void
    {
        $shipment->refresh();

        if (! $shipment->inbound_plan_id || ! $shipment->placement_option_id) {
            throw new \RuntimeException(
                "Kein Inbound-Plan oder keine Placement Option für FBA-Shipment {$shipment->id}."
            );
        }

        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);
        $planId = $shipment->inbound_plan_id;

        $isLtl = $shipment->packaging_type === 'ltl';

        $shipments = collect($shipment->shipment_ids)->map(function ($sid) use ($shipment, $isLtl) {
            $config = [
                'shipmentId' => $sid,
                'contactInformation' => [
                    'name' => $shipment->ship_from_name ?? $shipment->amazonAccount->tenant->name ?? 'FBA Händler',
                    'phoneNumber' => $shipment->ship_from_phone ?? '',
                ],
                'readyToShipWindow' => [
                    'start' => now()->addDay()->format('Y-m-d\TH:i:s\Z'),
                ],
            ];

            if ($isLtl) {
                $totalValue = $shipment->items()->sum('quantity') * 10;
                $config['freightInformation'] = [
                    'freightClass' => 'NONE',
                    'declaredValue' => [
                        'code' => 'EUR',
                        'amount' => (float) number_format($totalValue, 2, '.', ''),
                    ],
                ];

                $pallets = $shipment->pallets()->get();
                if ($pallets->isNotEmpty()) {
                    $config['pallets'] = $pallets->map(fn ($p) => [
                        'quantity' => 1,
                        'stackability' => $p->is_stacked ? 'STACKABLE' : 'NON_STACKABLE',
                        'weight' => [
                            'unit' => $p->weight_unit === 'KG' ? 'KG' : 'LB',
                            'value' => (float) $p->weight_value,
                        ],
                        'dimensions' => [
                            'unitOfMeasurement' => $p->dimension_unit === 'CM' ? 'CM' : 'IN',
                            'length' => (float) $p->length,
                            'width' => (float) $p->width,
                            'height' => (float) $p->height,
                        ],
                    ])->values()->toArray();
                }
            }

            return $config;
        })->values()->toArray();

        $payload = [
            'placementOptionId' => $shipment->placement_option_id,
            'shipmentTransportationConfigurations' => $shipments,
        ];

        $resp = Http::withHeaders($headers)
            ->post(
                "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/transportationOptions",
                $payload,
            );

        $this->logResponse('Generate Transportation Options POST', $resp, [
            'planId' => $planId,
            'payload' => $payload,
        ]);

        if ($resp->successful()) {
            $operationId = $resp->json('operationId');

            if ($operationId) {
                $this->pollOperation($token, $operationId);
            }
        } else {
            $body = $resp->body();
            $status = $resp->status();
            $lowerBody = strtolower($body);

            $alreadyGenerated =
                str_contains($lowerBody, 'already generated')
                || str_contains($lowerBody, 'already exists');

            if (! $alreadyGenerated) {
                throw new \RuntimeException(
                    "Generate Transportation Options fehlgeschlagen ({$status}): {$body}"
                );
            }

            Log::warning('Transportation Options wurden bereits generiert', [
                'planId' => $planId,
                'status' => $status,
            ]);
        }
    }

    public function prepareTransportationOptions(FbaShipment $shipment): void
    {
        $shipment->refresh();

        if (! $shipment->inbound_plan_id) {
            throw new \RuntimeException('Kein Inbound-Plan vorhanden.');
        }

        if (! $shipment->placement_option_id) {
            throw new \RuntimeException('Keine Placement-Option vorhanden.');
        }

        if ($shipment->status !== FbaShipment::STATUS_PLACEMENT_CONFIRMED) {
            $this->confirmPlacementOption($shipment);
            $shipment->refresh();
        }

        try {
            $this->generateTransportationOptions($shipment);
        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'has been confirmed for shipment')) {
                Log::info('Transportation Option bereits bestätigt', [
                    'shipment_id' => $shipment->id,
                ]);

                $shipment->update([
                    'status' => FbaShipment::STATUS_TRANSPORTATION_CONFIRMED,
                ]);

                return;
            }

            throw $e;
        }

        $shipment->update([
            'status' => FbaShipment::STATUS_TRANSPORTATION_OPTIONS,
        ]);
    }

    public function getTransportationOptions(FbaShipment $shipment, string $amazonShipmentId): array
    {
        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);
        $planId = $shipment->inbound_plan_id;

        $allOptions = [];
        $paginationToken = null;

        do {
            $url = "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/transportationOptions?shipmentId={$amazonShipmentId}";

            if ($paginationToken) {
                $url .= '&paginationToken='.urlencode($paginationToken);
            }

            $resp = Http::withHeaders($headers)
                ->get($url);

            $this->logResponse('Transportation Options GET', $resp, [
                'planId' => $planId,
                'shipmentId' => $amazonShipmentId,
            ]);

            $resp->throw();

            $options = $resp->json('transportationOptions', []);
            $allOptions = array_merge($allOptions, $options);

            $paginationToken = $resp->json('pagination.nextToken');
        } while ($paginationToken);

        return $allOptions;
    }

    public function confirmTransportationOption(
        FbaShipment $shipment,
        string $amazonShipmentId,
        string $transportationOptionId,
    ): void {
        if (! $shipment->amazonAccount) {
            throw new \RuntimeException(
                "Kein AmazonAccount für FBA-Shipment {$shipment->id} vorhanden."
            );
        }

        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);
        $planId = $shipment->inbound_plan_id;

        $url =
            "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/"
            ."{$planId}/transportationOptions/confirmation";

        $body = [
            'transportationSelections' => [
                [
                    'shipmentId' => $amazonShipmentId,
                    'transportationOptionId' => $transportationOptionId,
                ],
            ],
        ];

        $resp = Http::withHeaders($headers)
            ->post($url, $body);

        $this->logResponse('Confirm Transportation Option', $resp, [
            'planId' => $planId,
            'shipmentId' => $amazonShipmentId,
            'transportationOptionId' => $transportationOptionId,
            'body' => $body,
        ]);

        $resp->throw();

        $operationId = $resp->json('operationId');

        if ($operationId) {
            $this->pollOperation($token, $operationId);
        }

        Log::info("Transportation Option bestätigt: {$transportationOptionId}", [
            'planId' => $planId,
            'shipmentId' => $amazonShipmentId,
        ]);
    }

    public function listPrepDetails(string $marketplaceId): array
    {
        $account = AmazonAccount::where('marketplace_id', $marketplaceId)
            ->where('tenant_id', Auth::user()->tenant_id)
            ->firstOrFail();

        $token = $this->auth->getAccessToken($account);
        $headers = $this->headers($token);

        $resp = Http::withHeaders($headers)
            ->get("{$this->baseUrl}/inbound/fba/2024-03-20/prepDetails", [
                'marketplaceIds' => $marketplaceId,
            ]);

        $resp->throw();

        return $resp->json('prepDetails', []);
    }

    public function submitPalletInfo(FbaShipment $shipment): void
    {
        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);
        $planId = $shipment->inbound_plan_id;

        $pallets = $shipment->pallets()->get();

        if ($pallets->isEmpty()) {
            throw new \RuntimeException('Keine Paletten vorhanden.');
        }

        $palletData = $pallets->map(function (FbaShipmentPallet $pallet) {
            $palletItem = [
                'palletId' => $pallet->pallet_id,
            ];

            if ($pallet->weight_value) {
                $palletItem['weight'] = [
                    'value' => $pallet->weight_value,
                    'unit' => $pallet->weight_unit === 'KG' ? 'KILOGRAMS' : 'POUNDS',
                ];
            }

            if ($pallet->length && $pallet->width && $pallet->height) {
                $palletItem['dimensions'] = [
                    'length' => $pallet->length,
                    'width' => $pallet->width,
                    'height' => $pallet->height,
                    'unit' => $pallet->dimension_unit === 'CM' ? 'CENTIMETER' : 'INCHES',
                ];
            }

            $palletItem['isStackable'] = $pallet->is_stacked;

            if ($pallet->carton_ids) {
                $palletItem['contents'] = collect($pallet->carton_ids)
                    ->map(fn ($cartonId) => ['cartonId' => $cartonId])
                    ->values()
                    ->toArray();
            }

            return $palletItem;
        })->values()->toArray();

        Http::withHeaders($headers)
            ->post(
                "{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/pallets",
                ['palletList' => $palletData],
            )
            ->throw();

        $this->poll($token, $planId);

        Log::info('Pallet-Info eingereicht', [
            'planId' => $planId,
            'pallets' => count($palletData),
        ]);
    }

    public function generateLabels(FbaShipment $shipment): array
    {
        $labelService = app(FbaLabelStorageService::class);

        $this->fetchAmazonBoxIds($shipment);

        return $labelService->downloadAndStore($shipment);
    }

    private function fetchAmazonBoxIds(FbaShipment $shipment): void
    {
        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);
        $planId = $shipment->inbound_plan_id;

        foreach ($shipment->splits()->get() as $split) {
            $resp = Http::withHeaders($headers)
                ->get("{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/shipments/{$split->amazon_shipment_id}");

            $this->logResponse('GetShipment für BoxIds', $resp, [
                'planId' => $planId,
                'shipmentId' => $split->amazon_shipment_id,
            ]);

            if (! $resp->successful()) {
                continue;
            }

            $trackingItems = $resp->json('trackingDetails.spdTrackingDetail.spdTrackingItems', []);

            Log::info('GetShipment trackingItems', [
                'shipmentId' => $split->amazon_shipment_id,
                'trackingItems' => $trackingItems,
            ]);

            $cartons = $shipment->cartons()->get();

            foreach ($trackingItems as $index => $item) {
                $boxId = $item['boxId'] ?? null;

                if ($boxId && $cartons->has($index)) {
                    $cartons[$index]->update(['amazon_box_id' => $boxId]);

                    Log::info('amazon_box_id gesetzt', [
                        'carton_id' => $cartons[$index]->carton_id,
                        'amazon_box_id' => $boxId,
                    ]);
                }
            }
        }
    }

    private function fetchShipmentConfirmationIds(
        FbaShipment $shipment,
        string $token,
        array $headers,
    ): void {
        $planId = $shipment->inbound_plan_id;

        foreach ($shipment->splits()->get() as $split) {
            if (filled($split->shipment_confirmation_id)) {
                continue;
            }

            $resp = Http::withHeaders($headers)
                ->get("{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}/shipments/{$split->amazon_shipment_id}");

            $this->logResponse('GetShipment für ConfirmationId', $resp, [
                'planId' => $planId,
                'shipmentId' => $split->amazon_shipment_id,
            ]);

            if ($resp->successful()) {
                $confirmationId = $resp->json('shipmentConfirmationId');

                if ($confirmationId) {
                    $split->update(['shipment_confirmation_id' => $confirmationId]);

                    Log::info("shipment_confirmation_id gesetzt", [
                        'splitId' => $split->id,
                        'amazonShipmentId' => $split->amazon_shipment_id,
                        'confirmationId' => $confirmationId,
                    ]);
                } else {
                    Log::warning('API lieferte kein shipmentConfirmationId', [
                        'splitId' => $split->id,
                        'shipmentId' => $split->amazon_shipment_id,
                        'response' => $resp->json(),
                    ]);
                }

                foreach ($resp->json('boxes', []) as $box) {
                    $boxId = $box['boxId'] ?? null;
                    $sellerHandle = $box['sellerHandle'] ?? null;

                    if ($boxId && $sellerHandle) {
                        $shipment->cartons()
                            ->where('carton_id', $sellerHandle)
                            ->update(['amazon_box_id' => $boxId]);
                    }
                }
            } else {
                Log::warning('GetShipment fehlgeschlagen', [
                    'splitId' => $split->id,
                    'shipmentId' => $split->amazon_shipment_id,
                    'status' => $resp->status(),
                ]);
            }
        }
    }

    public function setPrepDetails(FbaShipment $shipment): void
    {
        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);

        $prepData = $shipment->items
            ->filter(fn ($item) => $item->prep_category || $item->prep_instruction)
            ->map(function ($item) {
                return [
                    'msku' => $item->sku,
                    'prepCategory' => $item->prep_category ?: 'NONE',
                    'prepTypes' => $item->prep_instruction
                        ? [$item->prep_instruction]
                        : ['ITEM_NO_PREP'],
                ];
            })
            ->values()
            ->toArray();

        if (empty($prepData)) {
            return;
        }

        Http::withHeaders($headers)
            ->post(
                "{$this->baseUrl}/inbound/fba/2024-03-20/prepDetails",
                [
                    'marketplaceId' => $shipment->marketplace_id,
                    'prepDetails' => $prepData,
                ],
            )
            ->throw();

        Log::info("Prep Details gesetzt für Shipment {$shipment->internal_ref}");
    }

    public function getShipmentStatus(FbaShipment $shipment): array
    {
        $token = $this->auth->getAccessToken($shipment->amazonAccount);
        $headers = $this->headers($token);
        $planId = $shipment->inbound_plan_id;

        $resp = Http::withHeaders($headers)
            ->get("{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}");

        $resp->throw();

        $planData = $resp->json();

        foreach ($planData['shipments'] ?? [] as $apiShipment) {
            $amazonShipmentId = $apiShipment['shipmentId'] ?? null;

            if (! $amazonShipmentId) {
                continue;
            }

            $splitStatus = match ($apiShipment['status'] ?? '') {
                'RECEIVING' => 'receiving',
                'CLOSED' => 'closed',
                'SHIPPED' => 'shipped',
                'WORKING' => 'working',
                'READY_TO_SHIP' => 'ready_to_ship',
                default => $apiShipment['status'] ?? 'unknown',
            };

            FbaInboundSplit::where('fba_shipment_id', $shipment->id)
                ->where('amazon_shipment_id', $amazonShipmentId)
                ->update([
                    'shipment_confirmation_id' => $apiShipment['shipmentConfirmationId'] ?? null,
                    'status' => $splitStatus,
                ]);
        }

        $newStatus = match ($planData['status'] ?? '') {
            'VOIDED' => 'cancelled',
            'SHIPPED' => FbaShipment::STATUS_SHIPPED,
            default => null,
        };

        if ($newStatus) {
            $shipment->update(['status' => $newStatus]);
        }

        return [
            'plan_status' => $planData['status'] ?? 'UNKNOWN',
            'shipments' => $planData['shipments'] ?? [],
        ];
    }

    public function getInventorySummaries(string $marketplaceId, string $granularityId): array
    {
        $account = AmazonAccount::where('marketplace_id', $marketplaceId)
            ->where('tenant_id', Auth::user()->tenant_id)
            ->firstOrFail();

        $token = $this->auth->getAccessToken($account);
        $headers = $this->headers($token);

        $resp = Http::withHeaders($headers)
            ->get("{$this->baseUrl}/fba/inventory/v1/summaries", [
                'details' => true,
                'granularityType' => 'Marketplace',
                'granularityId' => $granularityId,
                'marketplaceIds' => $marketplaceId,
            ]);

        $resp->throw();

        return $resp->json('payload.inventorySummaries', []);
    }

    private function poll(string $token, string $planId, ?int $maxSeconds = null): void
    {
        $maxSeconds ??= 60;
        $start = time();

        do {
            usleep(500_000);

            $resp = Http::withHeaders($this->headers($token))
                ->get("{$this->baseUrl}/inbound/fba/2024-03-20/inboundPlans/{$planId}");

            if ($resp->failed()) {
                if (in_array($resp->status(), [429, 500, 503], true)) {
                    continue;
                }

                throw new \RuntimeException(
                    "SP-API {$resp->status()} — PlanId: {$planId}. "
                    .json_encode($resp->json('errors', []), JSON_UNESCAPED_UNICODE)
                );
            }

            $planData = $resp->json();
            $status = $planData['status'] ?? 'UNKNOWN';

            if (in_array($status, ['READY_TO_SHIP', 'SHIPPED', 'CLOSED'], true)) {
                Log::info("Plan {$planId} Status: {$status}");

                return;
            }

            if (in_array($status, ['VOIDED', 'ERROR'], true)) {
                throw new \RuntimeException(
                    'Amazon SP-API Plan-Fehler: '
                    .json_encode($planData['operationProblems'] ?? $status, JSON_UNESCAPED_UNICODE)
                );
            }

            if (time() - $start > $maxSeconds) {
                throw new \RuntimeException(
                    "SP-API Timeout nach {$maxSeconds}s — PlanId: {$planId}"
                );
            }
        } while (true);
    }

    private function pollOperation(
        string $token,
        string $operationId,
        ?int $maxSeconds = null,
    ): void {
        $maxSeconds ??= config('fba.poll_max_seconds', 180);
        $start = time();

        do {
            usleep((int) (config('fba.poll_interval', 1) * 1_000_000));

            $url = "{$this->baseUrl}/inbound/fba/2024-03-20/operations/{$operationId}";
            $resp = Http::withHeaders($this->headers($token))->get($url);

            Log::info('SP-API pollOperation', [
                'url' => $url,
                'status' => $resp->status(),
                'body' => $resp->body(),
            ]);

            if ($resp->failed()) {
                if (in_array($resp->status(), [429, 500, 503], true)) {
                    sleep(2);

                    continue;
                }

                throw new \RuntimeException(
                    "SP-API {$resp->status()} — OperationId: {$operationId}. "
                    .$resp->body()
                );
            }

            $operation = $resp->json();
            $status = strtoupper((string) ($operation['operationStatus'] ?? 'IN_PROGRESS'));

            if ($status === 'SUCCESS') {
                Log::info("Operation {$operationId} SUCCESS");

                return;
            }

            if (in_array($status, ['FAILED', 'ERROR'], true)) {
                throw new \RuntimeException(
                    'Operation fehlgeschlagen: '
                    .json_encode(
                        $operation['operationProblems'] ?? $operation,
                        JSON_UNESCAPED_UNICODE,
                    )
                );
            }

            if (time() - $start > $maxSeconds) {
                throw new \RuntimeException(
                    "Operation Timeout nach {$maxSeconds}s — OpId: {$operationId}"
                );
            }
        } while (true);
    }

    private function logResponse(string $message, $response, array $context = []): void
    {
        Log::info($message, array_merge($context, [
            'status' => $response->status(),
            'body' => $response->body(),
        ]));
    }

    private function headers(string $token): array
    {
        return [
            'x-amz-access-token' => $token,
            'Content-Type' => 'application/json',
        ];
    }
}
