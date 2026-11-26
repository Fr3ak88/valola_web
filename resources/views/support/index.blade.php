@extends('layouts.app')

@section('title', 'Support Tickets')

@section('content')
<div class="page-header">
    <div style="display:flex;align-items:center;justify-content:space-between;width:100%;flex-wrap:wrap;gap:var(--space-4)">
        <div>
            <div class="page-title">Support Tickets</div>
            <div class="page-subtitle">{{ $tickets->total() }} Tickets</div>
        </div>
        <a href="{{ route('support.create') }}" class="btn btn-primary">
            <i data-lucide="plus" width="16" height="16"></i> Neues Ticket
        </a>
    </div>
</div>

@if($tickets->isEmpty())
<div class="card" style="max-width:600px;margin:0 auto">
    <div class="card-body" style="text-align:center;padding:var(--space-12) var(--space-6)">
        <i data-lucide="inbox" width="64" height="64" style="color:var(--color-text-faint);margin-bottom:var(--space-4)"></i>
        <h3 style="margin:0 0 var(--space-2);color:var(--color-text)">Keine Tickets vorhanden</h3>
        <p style="color:var(--color-text-muted);margin:0 0 var(--space-6)">Erstelle dein erstes Support-Ticket</p>
        <a href="{{ route('support.create') }}" class="btn btn-primary">
            <i data-lucide="plus" width="16" height="16"></i> Erstes Ticket anlegen
        </a>
    </div>
</div>
@else
<div class="card">
    <div class="card-body" style="padding:0">
        <div class="table-scroll" style="overflow-x:auto">
            <table class="data-table" style="width:100%;border-collapse:collapse">
                <thead>
                    <tr style="background:var(--color-surface-2);border-bottom:1px solid var(--color-border)">
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">ID</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">Betreff</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">Kunde</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">Kategorie</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">Priorität</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">Status</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">Erstellt</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:right;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tickets as $ticket)
                    <tr style="border-bottom:1px solid var(--color-border);transition:background var(--transition)">
                        <td style="padding:var(--space-3) var(--space-4)">
                            <div style="font-family:var(--font-mono);font-size:var(--text-sm);color:var(--color-text-muted)">#{{ $ticket->id }}</div>
                        </td>
                        <td style="padding:var(--space-3) var(--space-4)">
                            <a href="{{ route('support.show', $ticket) }}" style="font-weight:500;color:var(--color-text);text-decoration:none;transition:color var(--transition)" onmouseover="this.style.color='var(--color-primary)'" onmouseout="this.style.color='var(--color-text)'">{{ $ticket->subject }}</a>
                        </td>
                        <td style="padding:var(--space-3) var(--space-4);color:var(--color-text-muted);font-size:var(--text-sm)">
                            @if($ticket->customer)
                                {{ $ticket->customer->name }} ({{ $ticket->customer->email }})
                            @else
                                @if($ticket->customer_email && isset($users[$ticket->customer_email]))
                                    {{ $users[$ticket->customer_email] }}
                                @else
                                    <span class="text-muted">Intern</span>
                                @endif
                            @endif
                        </td>
                        <td style="padding:var(--space-3) var(--space-4);font-size:var(--text-sm)">{{ $ticket->category }}</td>
                        <td style="padding:var(--space-3) var(--space-4)">
                            @if($ticket->priority === 'high')
                                <span class="badge badge-danger">{{ $ticket->priority }}</span>
                            @elseif($ticket->priority === 'low')
                                <span class="badge badge-info">{{ $ticket->priority }}</span>
                            @else
                                <span class="badge badge-secondary">{{ $ticket->priority }}</span>
                            @endif
                        </td>
                        <td style="padding:var(--space-3) var(--space-4)">
                            @if($ticket->status === 'open')
                                <span class="badge badge-warning">{{ $ticket->status_label }}</span>
                            @elseif($ticket->status === 'in_progress')
                                <span class="badge badge-info">{{ $ticket->status_label }}</span>
                            @else
                                <span class="badge badge-success">{{ $ticket->status_label }}</span>
                            @endif
                        </td>
                        <td style="padding:var(--space-3) var(--space-4);font-size:var(--text-sm);color:var(--color-text-muted);font-family:var(--font-mono)"><time datetime="{{ $ticket->created_at->utc()->toIso8601String() }}" data-local-time>{{ $ticket->created_at->format('d.m.Y H:i') }}</time></td>
                        <td style="padding:var(--space-3) var(--space-4);text-align:right">
                            <a href="{{ route('support.show', $ticket) }}" class="btn btn-sm btn-secondary" style="padding:var(--space-2) var(--space-3);font-size:var(--text-sm)">Details</a>
                            @if(auth()->user()->canManageUsers())
                                <button type="button" class="btn btn-sm btn-danger" style="padding:var(--space-2) var(--space-3);font-size:var(--text-sm)" data-delete-ticket data-action="{{ route('support.destroy', $ticket) }}" data-subject="{{ $ticket->subject }}">{{ __('support.delete') }}</button>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

@if(auth()->user()->canManageUsers())
<div id="deleteTicketModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="deleteTicketTitle" onclick="if(event.target===this)closeDeleteTicketModal()">
    <div class="modal-card mobile-stack">
        <div id="deleteTicketTitle" class="card-title">{{ __('support.delete_ticket') }}</div>
        <p style="margin:var(--space-3) 0 0;color:var(--color-text-muted)">{{ __('support.confirm_delete') }}</p>
        <p id="deleteTicketSubject" style="margin:var(--space-3) 0 0;font-weight:600"></p>
        <form id="deleteTicketForm" method="POST" action="" class="mobile-stack" style="display:flex;justify-content:flex-end;gap:var(--space-3);margin-top:var(--space-6)">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-secondary" onclick="closeDeleteTicketModal()">{{ __('support.cancel') }}</button>
            <button type="submit" class="btn btn-danger">{{ __('support.delete') }}</button>
        </form>
    </div>
</div>

<style>
.modal-overlay{display:none;position:fixed;inset:0;z-index:100;background:rgba(0,0,0,.5);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:var(--space-6)}
.modal-overlay.open{display:flex}
.modal-card{width:100%;max-width:32rem;background:var(--color-surface);border-radius:var(--radius-xl);padding:var(--space-6);box-shadow:var(--shadow-lg)}
</style>

<script>
const deleteTicketModal = document.getElementById('deleteTicketModal');
const deleteTicketForm = document.getElementById('deleteTicketForm');
const deleteTicketSubject = document.getElementById('deleteTicketSubject');

document.querySelectorAll('[data-delete-ticket]').forEach((button) => {
    button.addEventListener('click', () => {
        deleteTicketForm.action = button.dataset.action;
        deleteTicketSubject.textContent = button.dataset.subject;
        deleteTicketModal.classList.add('open');
    });
});

function closeDeleteTicketModal() {
    deleteTicketModal.classList.remove('open');
}

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeDeleteTicketModal();
    }
});
</script>
@endif
@endsection
