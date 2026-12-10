<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Support\SupportMessage;
use App\Models\Support\SupportTicket;
use App\Models\User;
use App\Notifications\SupportTicketActivity;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function index()
    {
        $customer = auth('customer')->user();
        $tickets = $customer->supportTickets()->latest()->paginate(15);

        return view('customer.support.index', compact('tickets'));
    }

    public function create()
    {
        return view('customer.support.create');
    }

    public function store(Request $request)
    {
        $customer = auth('customer')->user();
        $tenantId = $customer->tenant_id;

        $data = $request->validate([
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
            'category' => 'required|in:technical,billing,general,other',
            'priority' => 'required|in:low,medium,high',
            'attachments' => 'nullable|array',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        $ticket = SupportTicket::create([
            'tenant_id' => $tenantId,
            'customer_id' => $customer->id,
            'customer_email' => $customer->email,
            'subject' => $data['subject'],
            'message' => $data['message'],
            'category' => $data['category'],
            'priority' => $data['priority'],
            'status' => 'open',
        ]);

        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('support/'.$tenantId, 'public');
                $attachments[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'size' => $file->getSize(),
                    'mime' => $file->getMimeType(),
                ];
            }
        }

        if ($attachments) {
            SupportMessage::create([
                'support_ticket_id' => $ticket->id,
                'customer_id' => $customer->id,
                'message' => '',
                'is_internal' => false,
                'attachments' => $attachments,
            ]);
        }

        $this->notifyTenantUsers($ticket, __('support.new_request', ['name' => $customer->name, 'subject' => $ticket->subject]));

        return redirect()->route('customer.support.index')
            ->with('success', __('support.portal_ticket_created'));
    }

    public function show(int $ticketId)
    {
        $customer = auth('customer')->user();
        $ticket = $this->ticket($ticketId, $customer->id);

        $ticket->load(['messages' => fn ($q) => $q->with('customer', 'user')->oldest()]);

        return view('customer.support.show', compact('ticket'));
    }

    public function reply(Request $request, int $ticketId)
    {
        $customer = auth('customer')->user();
        $tenantId = $customer->tenant_id;
        $ticket = $this->ticket($ticketId, $customer->id);
        abort_if($ticket->status === 'closed', 403, __('support.ticket_closed'));

        $data = $request->validate([
            'message' => 'required|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('support/'.$tenantId, 'public');
                $attachments[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'size' => $file->getSize(),
                    'mime' => $file->getMimeType(),
                ];
            }
        }

        SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'customer_id' => $customer->id,
            'message' => $data['message'],
            'is_internal' => false,
            'attachments' => $attachments,
        ]);

        if ($ticket->status === 'open') {
            $ticket->update(['status' => 'in_progress']);
        }

        $this->notifyTenantUsers($ticket, __('support.new_reply', ['name' => $customer->name, 'subject' => $ticket->subject]));

        return back()->with('success', __('support.reply_sent'));
    }

    private function ticket(int $ticketId, int $customerId): SupportTicket
    {
        return SupportTicket::on('tenant')
            ->withoutGlobalScope('tenant')
            ->whereKey($ticketId)
            ->where('tenant_id', auth('customer')->user()->tenant_id)
            ->where('customer_id', $customerId)
            ->firstOrFail();
    }

    private function notifyTenantUsers(SupportTicket $ticket, string $message): void
    {
        User::where('tenant_id', $ticket->tenant_id)
            ->each(fn (User $user) => $user->notify(new SupportTicketActivity($ticket, $message)));
    }
}
