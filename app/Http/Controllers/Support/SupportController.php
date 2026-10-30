<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Models\Crm\Customer;

use App\Mail\SupportReplyMail;
use App\Notifications\SupportTicketActivity;
use App\Models\Support\SupportMessage;
use App\Models\Support\SupportTicket;
use App\Models\TimeTracking\TimeEntry;
use App\Models\User;
use App\Models\Tenant;
use App\Traits\Encryptable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class SupportController extends Controller
{
    use Encryptable;
    public function index()
    {
        $user = auth()->user();
        $tenant = $user->tenant;

        if ($user->isFirmenadmin() || $user->isSuperadmin()) {
            $tickets = SupportTicket::where('tenant_id', $tenant->id)
                ->with('customer')
                ->latest()
                ->paginate(15);
        } else {
            $tickets = SupportTicket::where('tenant_id', $tenant->id)
                ->where('customer_email', $user->email)
                ->with('customer')
                ->latest()
                ->paginate(15);
        }

        $users = User::where('tenant_id', $tenant->id)->pluck('name', 'email');

        return view('support.index', compact('tickets', 'users'));
    }

    public function create()
    {
        return view('support.create');
    }

    public function store(Request $request)
    {
        $tenant = auth()->user()->tenant;
        $user = auth()->user();

        $data = $request->validate([
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
            'category' => 'required|in:technical,billing,general,other',
            'priority' => 'required|in:low,medium,high',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:10240',
        ]);

        $supportTenant = Tenant::on('central')->findOrFail(1);

        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('support/' . $supportTenant->id, 'public');
                $attachments[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'size' => $file->getSize(),
                    'mime' => $file->getMimeType(),
                ];
            }
        }

        $ticket = $supportTenant->run(function () use ($tenant, $user, $data, $attachments, $supportTenant) {
            $customer = Customer::where('company', $tenant->company)->firstOrFail();

            $ticket = SupportTicket::create([
                'tenant_id' => $supportTenant->id,
                'customer_id' => $customer->id,
                'customer_email' => $customer->email,
                'subject' => $data['subject'],
                'message' => $data['message'],
                'category' => $data['category'],
                'priority' => $data['priority'],
                'status' => 'open',
            ]);

            if ($attachments) {
                SupportMessage::create([
                    'support_ticket_id' => $ticket->id,
                    'user_id' => $user->id,
                    'message' => '',
                    'is_internal' => false,
                    'attachments' => $attachments,
                ]);
            }

            return $ticket;
        });

        $supportUrl = 'https://' . $supportTenant->domain . '/support/' . $ticket->id;
        User::where('tenant_id', $supportTenant->id)
            ->each(fn (User $supportUser) => $supportUser->notify(new SupportTicketActivity(
                $ticket,
                __('support.new_request', ['name' => "{$tenant->company} ({$user->name})", 'subject' => $ticket->subject]),
                $supportUrl,
            )));

        return redirect()->route('support.index')
            ->with('success', __('support.ticket_created'));
    }

    public function show(int $ticketId)
    {
        $ticket = $this->ticket($ticketId);
        abort_if($ticket->tenant_id !== auth()->user()->tenant_id, 403);

        $user = auth()->user();
        if (!$user->isFirmenadmin() && !$user->isSuperadmin()) {
            abort_if($ticket->customer_email !== $user->email, 403);
        }

        $ticket->load(['customer', 'documents', 'messages' => fn($q) => $q->with('user')->oldest()]);
        $timeEntries = $user->hasModule('time_tracking')
            ? TimeEntry::on('tenant')->where('support_ticket_id', $ticket->id)->latest('entry_date')->latest()->get()
            : collect();
        $trackedMinutes = $timeEntries->sum('minutes');

        return view('support.show', compact('ticket', 'timeEntries', 'trackedMinutes'));
    }

    public function attachment(int $ticketId, int $messageId, int $attachment)
    {
        $ticket = $this->ticket($ticketId);
        abort_if($ticket->tenant_id !== auth()->user()->tenant_id, 403);

        $user = auth()->user();
        if (! $user->isFirmenadmin() && ! $user->isSuperadmin()) {
            abort_if($ticket->customer_email !== $user->email, 403);
        }

        $message = $ticket->messages()->findOrFail($messageId);
        $file = $message->attachments[$attachment] ?? abort(404);
        $path = $file['path'] ?? abort(404);
        $privatePath = storage_path("app/{$path}");
        $publicPath = Storage::disk('public')->path($path);
        $absolutePath = is_file($privatePath) ? $privatePath : $publicPath;

        abort_unless(is_file($absolutePath), 404);

        return response()->file($absolutePath, [
            'Content-Type' => $file['mime'] ?? mime_content_type($absolutePath),
        ]);
    }

    public function reply(Request $request, int $ticketId)
    {
        $ticket = $this->ticket($ticketId);
        abort_if($ticket->tenant_id !== auth()->user()->tenant_id, 403);
        abort_if($ticket->status === 'closed', 403, __('support.ticket_closed'));

        $user = auth()->user();
        if (!$user->isFirmenadmin() && !$user->isSuperadmin()) {
            abort_if($ticket->customer_email !== $user->email, 403);
        }

        $data = $request->validate([
            'message' => 'required|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'nullable|file|max:10240',
        ]);

        $attachments = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('support/' . $ticket->tenant_id, 'public');
                $attachments[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'size' => $file->getSize(),
                    'mime' => $file->getMimeType(),
                ];
            }
        }

        $msg = SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => auth()->id(),
            'message' => $data['message'],
            'is_internal' => false,
            'attachments' => $attachments,
        ]);

        if ($ticket->status === 'open') {
            $ticket->update(['status' => 'in_progress']);
        }

        $this->sendReplyNotification($ticket, $msg);

        return back()->with('success', __('support.reply_sent'));
    }

    public function updateStatus(Request $request, int $ticketId)
    {
        $ticket = $this->ticket($ticketId);
        abort_if($ticket->tenant_id !== auth()->user()->tenant_id, 403);

        $user = auth()->user();
        if (!$user->isFirmenadmin() && !$user->isSuperadmin()) {
            abort_if($ticket->customer_email !== $user->email, 403);
        }

        $data = $request->validate([
            'status' => 'required|in:open,in_progress,closed',
        ]);

        $ticket->update(['status' => $data['status']]);

        return back()->with('success', __('support.status_updated'));
    }

    public function destroy(int $ticketId)
    {
        $ticket = $this->ticket($ticketId);
        abort_if($ticket->tenant_id !== auth()->user()->tenant_id, 403);
        abort_unless(auth()->user()->canManageUsers(), 403);

        $ticket->load('messages');
        foreach ($ticket->messages as $message) {
            Storage::disk('public')->delete(array_column($message->attachments ?? [], 'path'));
        }

        $ticket->delete();

        return redirect()->route('support.index')
            ->with('success', __('support.ticket_deleted'));
    }

    private function ticket(int $ticketId): SupportTicket
    {
        return SupportTicket::on('tenant')
            ->withoutGlobalScope('tenant')
            ->whereKey($ticketId)
            ->where('tenant_id', tenancy()->tenant->id)
            ->firstOrFail();
    }

    private function sendReplyNotification(SupportTicket $ticket, SupportMessage $message)
    {
        $tenant = $ticket->tenant;

        if (!$tenant->support_smtp_host || !$tenant->support_smtp_from_address || !$ticket->customer_email) {
            return;
        }

        config([
            'mail.default'                 => 'smtp',
            'mail.mailers.smtp.host'       => $tenant->support_smtp_host,
            'mail.mailers.smtp.port'       => $tenant->support_smtp_port,
            'mail.mailers.smtp.username'   => $tenant->support_smtp_username,
            'mail.mailers.smtp.password'   => $this->decryptIfPresent($tenant->support_smtp_password),
            'mail.mailers.smtp.encryption' => $tenant->support_smtp_encryption,
            'mail.from.address'            => $tenant->support_smtp_from_address,
            'mail.from.name'               => $tenant->support_smtp_from_name,
        ]);

        try {
            Mail::to($ticket->customer_email)
                ->send(new SupportReplyMail($ticket, $message, $tenant));
        } catch (\Exception $e) {
            \Log::error("Support-Mail fehlgeschlagen für Ticket #{$ticket->id}: " . $e->getMessage());
        }
    }
}
