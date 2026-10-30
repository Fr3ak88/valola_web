<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SupportController extends Controller
{
    private function tenantDb(Tenant $tenant): string
    {
        return $tenant->database()->getName();
    }

    public function index()
    {
        $tickets = collect();
        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            $dbName = $this->tenantDb($tenant);

            try {
                $tenantTickets = DB::select("SELECT * FROM `{$dbName}`.`support_tickets` WHERE tenant_id = ? ORDER BY created_at DESC", [$tenant->id]);
            } catch (\Throwable) {
                continue;
            }

            foreach ($tenantTickets as $ticket) {
                $this->decorateTicket($ticket, $tenant);
            }

            $tickets = $tickets->merge($tenantTickets);
        }

        $tickets = $tickets->sortByDesc('created_at')->values();
        $perPage = 20;
        $page = request()->integer('page', 1);
        $tickets = new LengthAwarePaginator(
            $tickets->forPage($page, $perPage)->values(),
            $tickets->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()],
        );

        return view('admin.support.index', compact('tickets'));
    }

    public function show(Tenant $tenant, int $ticketId)
    {
        $dbName = $this->tenantDb($tenant);

        try {
            $rows = DB::select("SELECT * FROM `{$dbName}`.`support_tickets` WHERE id = ? AND tenant_id = ? LIMIT 1", [$ticketId, $tenant->id]);
        } catch (\Throwable) {
            abort(404, __('shared.ticket_not_found'));
        }

        abort_if(empty($rows), 404, __('shared.ticket_not_found'));

        $ticket = (object) $rows[0];
        $this->decorateTicket($ticket, $tenant);
        $msgRows = DB::select("SELECT * FROM `{$dbName}`.`support_messages` WHERE support_ticket_id = ? ORDER BY created_at", [$ticket->id]);
        foreach ($msgRows as $message) {
            $message->author_name = $message->user_id ? __('shared.support') : __('shared.customer');
            $message->created_at_formatted = Carbon::parse($message->created_at, 'UTC')->format('d.m.Y H:i');
            $message->created_at_iso = Carbon::parse($message->created_at, 'UTC')->toIso8601String();
        }
        $ticket->messages = collect($msgRows);

        return view('admin.support.show', compact('ticket', 'tenant'));
    }

    private function decorateTicket(object $ticket, Tenant $tenant): void
    {
        $ticket->tenant_name = $tenant->name;
        $ticket->status_label = match ($ticket->status) {
            'open' => __('shared.open'),
            'in_progress' => __('shared.in_progress'),
            'closed' => __('shared.closed'),
            default => $ticket->status,
        };
        $ticket->created_at_formatted = Carbon::parse($ticket->created_at, 'UTC')->format('d.m.Y H:i');
        $ticket->created_at_iso = Carbon::parse($ticket->created_at, 'UTC')->toIso8601String();
    }

    public function updateStatus(Request $request, Tenant $tenant, int $ticketId)
    {
        $request->validate([
            'status' => 'required|in:open,in_progress,closed',
        ]);

        $dbName = $this->tenantDb($tenant);

        try {
            $updated = DB::statement("UPDATE `{$dbName}`.`support_tickets` SET status = ? WHERE id = ? AND tenant_id = ?", [$request->status, $ticketId, $tenant->id]);
        } catch (\Throwable) {
            abort(404, __('shared.ticket_not_found'));
        }

        abort_if(! $updated, 404, __('shared.ticket_not_found'));

        return back()->with('success', __('shared.status_updated'));
    }

    public function reply(Request $request, Tenant $tenant, int $ticketId)
    {
        $data = $request->validate([
            'message' => 'required|string|max:5000',
        ]);
        $dbName = $this->tenantDb($tenant);

        try {
            $ticket = DB::selectOne("SELECT id, status FROM `{$dbName}`.`support_tickets` WHERE id = ? AND tenant_id = ? LIMIT 1", [$ticketId, $tenant->id]);
            abort_if(! $ticket, 404, __('shared.ticket_not_found'));
            abort_if($ticket->status === 'closed', 403, __('shared.ticket_closed_reply'));

            DB::insert(
                "INSERT INTO `{$dbName}`.`support_messages` (support_ticket_id, user_id, message, is_internal, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())",
                [$ticketId, $request->user()->id, $data['message'], false],
            );

            if ($ticket->status === 'open') {
                DB::update("UPDATE `{$dbName}`.`support_tickets` SET status = 'in_progress', updated_at = NOW() WHERE id = ?", [$ticketId]);
            }
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            throw $exception;
        } catch (\Throwable) {
            abort(404, __('shared.ticket_reply_failed'));
        }

        return back()->with('success', __('shared.reply_saved'));
    }
}
