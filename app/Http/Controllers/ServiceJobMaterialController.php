<?php

namespace App\Http\Controllers;

use App\Models\Catalog\Produkt;
use App\Models\FieldService\FieldServiceJob;
use App\Models\Maintenance\MaintenanceRequest;
use App\Models\ServiceJobMaterial;
use Illuminate\Http\Request;

class ServiceJobMaterialController extends Controller
{
    public function storeMaintenance(Request $request, MaintenanceRequest $maintenance)
    {
        abort_if($maintenance->isBillingLocked(), 422, 'Der Job ist bereits für die Abrechnung reserviert.');
        $this->create($request, ['maintenance_request_id' => $maintenance->id]);

        if ($request->expectsJson()) {
            return response()->json(status: 201);
        }

        return back()->with('success', 'Material hinzugefügt.');
    }

    public function storeFieldService(Request $request, FieldServiceJob $fieldService)
    {
        abort_if($fieldService->isBillingLocked(), 422, 'Der Job ist bereits für die Abrechnung reserviert.');
        $this->create($request, ['field_service_job_id' => $fieldService->id]);

        if ($request->expectsJson()) {
            return response()->json(status: 201);
        }

        return back()->with('success', 'Material hinzugefügt.');
    }

    public function destroy(ServiceJobMaterial $material)
    {
        $material->delete();

        return back()->with('success', 'Material entfernt.');
    }

    private function create(Request $request, array $job): void
    {
        $data = $request->validate([
            'product_id' => 'nullable|integer', 'description' => 'nullable|string|max:255', 'quantity' => 'required|numeric|min:0.01',
            'unit' => 'nullable|string|max:10', 'unit_price' => 'nullable|numeric|min:0', 'tax_rate' => 'nullable|numeric|min:0|max:100', 'discount' => 'nullable|numeric|min:0|max:100', 'offline_sync_id' => 'nullable|uuid',
        ]);
        $product = ! empty($data['product_id']) ? Produkt::on('tenant')->findOrFail($data['product_id']) : null;
        abort_if(! $product && blank($data['description']), 422, 'Bitte wählen Sie einen Artikel oder geben Sie eine Beschreibung ein.');

        $offlineSyncId = $data['offline_sync_id'] ?? null;
        $attributes = $job + [
            'product_id' => $product?->id,
            'description' => $data['description'] ?: $product->name,
            'quantity' => $data['quantity'],
            'unit' => $data['unit'] ?: ($product?->einheit ?: 'stk'),
            'unit_price' => $data['unit_price'] ?? $product?->einzelpreis ?? 0,
            'tax_rate' => $data['tax_rate'] ?? $product?->steuersatz ?? 19,
            'discount' => $data['discount'] ?? 0,
        ];

        if ($offlineSyncId) {
            ServiceJobMaterial::on('tenant')->firstOrCreate(['offline_sync_id' => $offlineSyncId], $attributes + ['offline_sync_id' => $offlineSyncId]);
        } else {
            ServiceJobMaterial::on('tenant')->create($attributes);
        }
    }
}
