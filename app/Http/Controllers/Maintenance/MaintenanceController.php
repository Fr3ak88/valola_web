<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Models\Maintenance\MaintenanceAsset;
use App\Models\Maintenance\MaintenanceRequest;
use App\Models\Catalog\Produkt;
use Illuminate\Http\Request;

class MaintenanceController extends Controller
{
    public function index()
    {
        $requests = MaintenanceRequest::on('tenant')->with('asset')->latest()->paginate(20);
        $assets = MaintenanceAsset::on('tenant')->orderBy('name')->get();
        $openCount = MaintenanceRequest::on('tenant')->whereNotIn('status', ['done', 'cancelled'])->count();
        $overdueCount = MaintenanceRequest::on('tenant')->whereNotIn('status', ['done', 'cancelled'])->whereDate('scheduled_for', '<', today())->count();

        return view('maintenance.index', compact('requests', 'assets', 'openCount', 'overdueCount'));
    }

    public function storeAsset(Request $request)
    {
        MaintenanceAsset::on('tenant')->create($request->validate([
            'name' => 'required|string|max:255', 'reference' => 'nullable|string|max:100', 'category' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:255', 'next_maintenance_at' => 'nullable|date',
        ]));

        return back()->with('success', __('maintenance.asset_created'));
    }

    public function create()
    {
        return view('maintenance.create', ['assets' => MaintenanceAsset::on('tenant')->orderBy('name')->get(), 'types' => MaintenanceRequest::TYPES, 'priorities' => MaintenanceRequest::PRIORITIES]);
    }

    public function store(Request $request)
    {
        $maintenance = MaintenanceRequest::on('tenant')->create($this->validated($request));
        return redirect()->route('maintenance.show', $maintenance)->with('success', __('maintenance.request_created'));
    }

    public function show(MaintenanceRequest $maintenance)
    {
        $maintenance->load(['asset', 'materials.product', 'timeEntries' => fn ($query) => $query->latest('entry_date')->latest()]);
        return view('maintenance.show', ['maintenance' => $maintenance, 'statuses' => MaintenanceRequest::STATUSES, 'products' => Produkt::on('tenant')->orderBy('name')->get()]);
    }

    public function updateStatus(Request $request, MaintenanceRequest $maintenance)
    {
        $data = $request->validate(['status' => 'required|in:'.implode(',', array_keys(MaintenanceRequest::STATUSES))]);
        $data['completed_at'] = $data['status'] === 'done' ? now() : null;
        $maintenance->update($data);

        return back()->with('success', __('maintenance.status_updated'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'maintenance_asset_id' => 'nullable|exists:maintenance_assets,id', 'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000', 'type' => 'required|in:'.implode(',', array_keys(MaintenanceRequest::TYPES)),
            'priority' => 'required|in:'.implode(',', array_keys(MaintenanceRequest::PRIORITIES)), 'scheduled_for' => 'nullable|date',
        ]);
    }
}
