<?php

namespace App\Services\Billing;

use App\Models\Billing\RechnungAuftrag;
use App\Models\Billing\RechnungAuftragPosition;
use App\Enums\OrderUnit;
use App\Models\FieldService\FieldServiceJob;
use App\Models\Maintenance\MaintenanceRequest;

class OrderServiceActionService
{
    public function createForOrder(RechnungAuftrag $order, string $cycleKey): void
    {
        $order->loadMissing('positions.produkt');

        $kilometerPosition = $order->positions->first(fn (RechnungAuftragPosition $position) => OrderUnit::normalize($position->einheit) === OrderUnit::KILOMETER);

        foreach ($order->positions as $position) {
            $product = $position->produkt;
            if (! $product?->service_action) {
                continue;
            }

            $attributes = [
                'tenant_id' => $order->tenant_id,
                'order_id' => $order->id,
                'source_order_position_id' => $position->id,
                'source_product_id' => $product->id,
                'billing_cycle_key' => $cycleKey,
            ];

            $billing = [
                'customer_id' => $order->customer_id,
                'billable_quantity' => $position->menge,
                'hourly_rate' => $position->einzelpreis,
                'kilometer_rate' => $kilometerPosition?->einzelpreis ?? 0,
                'billing_tax_rate' => $position->steuersatz,
                'billing_discount' => $position->rabatt,
            ];

            if ($product->service_action === 'maintenance') {
                MaintenanceRequest::on('tenant')->firstOrCreate($attributes, $billing + [
                    'title' => $product->name,
                    'description' => $position->beschreibung,
                    'type' => 'preventive',
                    'priority' => 'medium',
                    'status' => 'planned',
                    'scheduled_for' => $cycleKey,
                ]);
            }

            if ($product->service_action === 'field_service') {
                FieldServiceJob::on('tenant')->firstOrCreate($attributes, $billing + [
                    'title' => $product->name,
                    'description' => $position->beschreibung,
                    'priority' => 'medium',
                    'status' => 'planned',
                    'scheduled_for' => \Illuminate\Support\Carbon::parse($cycleKey),
                ]);
            }
        }
    }
}
