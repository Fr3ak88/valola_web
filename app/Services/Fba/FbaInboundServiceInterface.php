<?php

namespace App\Services\Fba;

use App\Models\Fba\FbaShipment;


interface FbaInboundServiceInterface
{
    public function createInboundPlan(FbaShipment $shipment): void;

    public function register(FbaShipment $shipment): void;

    // Plan-Verwaltung
    public function cancelPlan(FbaShipment $shipment): void;

    public function listInboundPlans(string $marketplaceId, array $filters = []): array;

    public function getInboundPlan(string $planId): array;

    // LTL
    public function submitPalletInfo(FbaShipment $shipment): void;

    // Labels
    public function generateLabels(FbaShipment $shipment): array;

    // Prep Details
    public function setPrepDetails(FbaShipment $shipment): void;

    public function listPrepDetails(string $marketplaceId): array;

    // Shipment
    public function listShipmentItems(string $planId, string $shipmentId): array;

    public function updateShipmentName(string $planId, string $shipmentId, string $name): void;

    // Transportation Options (Carrier-Auswahl)
    public function confirmPlacementOption(FbaShipment $shipment): void;

    public function setPackingInformation(FbaShipment $shipment): void;

    public function prepareTransportationOptions(FbaShipment $shipment): void;

    public function generateTransportationOptions(FbaShipment $shipment): void;

    public function getTransportationOptions(FbaShipment $shipment, string $amazonShipmentId): array;

    public function confirmTransportationOption(FbaShipment $shipment, string $amazonShipmentId, string $transportationOptionId): void;

    // Plan-Storno bei Amazon
    public function cancelInboundPlan(string $planId, FbaShipment $shipment): void;

    // Status
    public function getShipmentStatus(FbaShipment $shipment): array;

    // Inventory
    public function getInventorySummaries(string $marketplaceId, string $granularityId): array;
}
