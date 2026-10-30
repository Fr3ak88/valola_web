<?php

namespace App\Http\Controllers\FieldService;

use App\Http\Controllers\Controller;
use App\Models\Crm\Customer;
use App\Models\FieldService\FieldServiceJob;
use App\Models\Catalog\Produkt;
use Illuminate\Http\Request;

class FieldServiceController extends Controller
{
    public function index()
    {
        $jobs = FieldServiceJob::on('tenant')->with('customer')->orderByRaw("CASE WHEN status IN ('done', 'cancelled') THEN 1 ELSE 0 END")->orderBy('scheduled_for')->paginate(20);
        $todayCount = FieldServiceJob::on('tenant')->whereDate('scheduled_for', today())->whereNotIn('status', ['done', 'cancelled'])->count();
        $openCount = FieldServiceJob::on('tenant')->whereNotIn('status', ['done', 'cancelled'])->count();

        return view('field-service.index', compact('jobs', 'todayCount', 'openCount'));
    }

    public function create()
    {
        return view('field-service.create', ['customers' => Customer::on('tenant')->orderBy('name')->get(), 'priorities' => FieldServiceJob::PRIORITIES]);
    }

    public function store(Request $request)
    {
        $job = FieldServiceJob::on('tenant')->create($this->validated($request));
        return redirect()->route('field-service.show', $job)->with('success', __('field_service.job_created'));
    }

    public function show(FieldServiceJob $fieldService)
    {
        $fieldService->load(['customer', 'documents', 'materials.product', 'timeEntries' => fn ($query) => $query->latest('entry_date')->latest()]);
        return view('field-service.show', ['fieldService' => $fieldService, 'statuses' => FieldServiceJob::STATUSES, 'products' => Produkt::on('tenant')->orderBy('name')->get()]);
    }

    public function updateStatus(Request $request, FieldServiceJob $fieldService)
    {
        $data = $request->validate(['status' => 'required|in:'.implode(',', array_keys(FieldServiceJob::STATUSES))]);
        $data['completed_at'] = $data['status'] === 'done' ? now() : null;
        $fieldService->update($data);

        return back()->with('success', __('field_service.status_updated'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'customer_id' => 'nullable|exists:customers,id', 'title' => 'required|string|max:255', 'description' => 'nullable|string|max:5000',
            'assigned_to' => 'nullable|string|max:255', 'priority' => 'required|in:'.implode(',', array_keys(FieldServiceJob::PRIORITIES)),
            'scheduled_for' => 'nullable|date', 'travel_minutes' => 'nullable|integer|min:0|max:1440',
            'kilometers' => 'nullable|numeric|min:0|max:999999.9', 'vehicle' => 'nullable|string|max:255',
        ]);
    }
}
