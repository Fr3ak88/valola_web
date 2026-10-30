<?php

namespace App\Http\Controllers\TimeTracking;

use App\Http\Controllers\Controller;
use App\Models\Crm\Customer;
use App\Models\FieldService\FieldServiceJob;
use App\Models\Maintenance\MaintenanceRequest;
use App\Models\Projectplannung\Project;
use App\Models\Support\SupportTicket;
use App\Models\TimeTracking\TimeEntry;
use Illuminate\Http\Request;

class TimeEntryController extends Controller
{
    public function index(Request $request)
    {
        $sortable = ['entry_date', 'minutes', 'assignment', 'company', 'author_name'];
        $sort = $request->input('sort', 'entry_date');
        $sort = in_array($sort, $sortable, true) ? $sort : 'entry_date';
        $direction = $request->input('direction', 'desc');
        $direction = in_array($direction, ['asc', 'desc'], true) ? $direction : 'desc';

        $entries = TimeEntry::on('tenant')->with(['customer', 'project', 'supportTicket.customer']);

        if ($search = trim((string) $request->input('search'))) {
            $entries->where(function ($query) use ($search) {
                $query->where('author_name', 'like', "%{$search}%")
                    ->orWhere('support_ticket_id', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customer) => $customer->where('company', 'like', "%{$search}%"))
                    ->orWhereHas('supportTicket.customer', fn ($customer) => $customer->where('company', 'like', "%{$search}%"))
                    ->orWhereHas('supportTicket', fn ($ticket) => $ticket->where('subject', 'like', "%{$search}%"));
            });
        }

        match ($sort) {
            'assignment' => $entries->orderByRaw("CASE
                WHEN time_entries.support_ticket_id IS NOT NULL THEN CONCAT('Ticket #', LPAD(time_entries.support_ticket_id, 10, '0'))
                WHEN time_entries.project_id IS NOT NULL THEN CONCAT('Projekt: ', COALESCE((SELECT name FROM projects WHERE projects.id = time_entries.project_id), ''))
                WHEN time_entries.customer_id IS NOT NULL THEN CONCAT('Kunde: ', COALESCE((SELECT COALESCE(company, name) FROM customers WHERE customers.id = time_entries.customer_id), ''))
                ELSE 'Allgemeine Erfassung'
            END {$direction}"),
            'company' => $entries->orderByRaw("COALESCE(
                (SELECT company FROM customers WHERE customers.id = time_entries.customer_id),
                (SELECT customers.company FROM customers INNER JOIN support_tickets ON support_tickets.customer_id = customers.id WHERE support_tickets.id = time_entries.support_ticket_id),
                ''
            ) {$direction}"),
            default => $entries->orderBy($sort, $direction),
        };

        $entries = $entries->latest('id')->paginate(50)->withQueryString();
        $projects = Project::on('tenant')->orderBy('name')->get(['id', 'name']);
        $tickets = SupportTicket::on('tenant')->latest()->get(['id', 'subject']);
        $customers = Customer::on('tenant')->orderBy('name')->get(['id', 'name', 'company', 'email', 'zip', 'city']);

        return view('zeiterfassung.index', compact('entries', 'projects', 'tickets', 'customers', 'sort', 'direction'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $this->validateReferences($data);

        $offlineSyncId = $data['offline_sync_id'] ?? null;
        unset($data['offline_sync_id']);

        $attributes = $data + [
            'user_id' => $request->user()->id,
            'author_name' => $request->user()->name,
        ];

        if ($offlineSyncId) {
            TimeEntry::on('tenant')->firstOrCreate(['offline_sync_id' => $offlineSyncId], $attributes + ['offline_sync_id' => $offlineSyncId]);
        } else {
            TimeEntry::on('tenant')->create($attributes);
        }

        if ($request->expectsJson()) {
            return response()->json(status: 201);
        }

        return back()->with('success', __('time.saved'));
    }

    public function destroy(Request $request, int $timeEntry)
    {
        $entry = TimeEntry::on('tenant')->whereKey($timeEntry)->firstOrFail();

        abort_if(
            ! $request->user()->canManageUsers() && $entry->user_id !== $request->user()->id,
            403,
            __('time.delete_denied'),
        );

        $entry->delete();

        return back()->with('success', __('time.deleted'));
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'support_ticket_id' => 'nullable|integer',
            'project_id' => 'nullable|integer',
            'maintenance_request_id' => 'nullable|integer',
            'field_service_job_id' => 'nullable|integer',
            'customer_id' => 'nullable|integer',
            'entry_date' => 'required|date',
            'minutes' => 'required|integer|min:1|max:1440',
            'description' => 'nullable|string|max:5000',
            'offline_sync_id' => 'nullable|uuid',
        ]);
    }

    private function validateReferences(array $data): void
    {
        if (! empty($data['support_ticket_id'])) {
            SupportTicket::on('tenant')->whereKey($data['support_ticket_id'])->firstOrFail();
        }

        if (! empty($data['project_id'])) {
            Project::on('tenant')->whereKey($data['project_id'])->firstOrFail();
        }

        if (! empty($data['maintenance_request_id'])) {
            MaintenanceRequest::on('tenant')->whereKey($data['maintenance_request_id'])->firstOrFail();
        }

        if (! empty($data['field_service_job_id'])) {
            FieldServiceJob::on('tenant')->whereKey($data['field_service_job_id'])->firstOrFail();
        }

        if (! empty($data['customer_id'])) {
            Customer::on('tenant')->whereKey($data['customer_id'])->firstOrFail();
        }
    }
}
