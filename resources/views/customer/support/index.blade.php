@extends('layouts.customer')

@section('title', __('support.my_tickets'))

@section('content')
<div class="page-header">
    <div style="display:flex;align-items:center;justify-content:space-between;width:100%;flex-wrap:wrap;gap:var(--space-4)">
        <div>
            <div class="page-title">{{ __('support.my_tickets') }}</div>
            <div class="page-subtitle">{{ $tickets->total() }} Tickets</div>
        </div>
        <a href="{{ route('customer.support.create') }}" class="btn btn-primary">
            <i data-lucide="plus" width="16" height="16"></i> {{ __('support.new_ticket') }}
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body" style="padding:0">
        @if($tickets->isEmpty())
            <div class="text-center py-8 text-muted">
                {{ __('support.no_tickets') }}
                <a href="{{ route('customer.support.create') }}" class="btn btn-primary btn-sm" style="margin-left:var(--space-3)">{{ __('support.first_ticket') }}</a>
            </div>
        @else
            <div class="table-scroll"><table class="article-table" style="width:100%">
                <thead>
                    <tr style="background:var(--color-surface-2);border-bottom:1px solid var(--color-border)">
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">ID</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">{{ __('support.subject') }}</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">{{ __('support.category') }}</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">{{ __('support.priority') }}</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">{{ __('support.status') }}</th>
                        <th style="padding:var(--space-3) var(--space-4);text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-muted)">{{ __('support.created') }}</th>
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
                            <a href="{{ route('customer.support.show', $ticket) }}" style="font-weight:500;color:var(--color-text);text-decoration:none" onmouseover="this.style.color='var(--color-primary)'" onmouseout="this.style.color='var(--color-text)'">{{ $ticket->subject }}</a>
                        </td>
                        <td style="padding:var(--space-3) var(--space-4);font-size:var(--text-sm)">{{ $ticket->category }}</td>
                        <td style="padding:var(--space-3) var(--space-4)">
                            @if($ticket->priority === 'high')
                                <span class="status-badge status-error">{{ $ticket->priority }}</span>
                            @elseif($ticket->priority === 'low')
                                <span class="status-badge status-info">{{ $ticket->priority }}</span>
                            @else
                                <span class="status-badge status-pending">{{ $ticket->priority }}</span>
                            @endif
                        </td>
                        <td style="padding:var(--space-3) var(--space-4)">
                            @if($ticket->status === 'open')
                                <span class="status-badge status-warn">{{ $ticket->status_label }}</span>
                            @elseif($ticket->status === 'in_progress')
                                <span class="status-badge status-info">{{ $ticket->status_label }}</span>
                            @else
                                <span class="status-badge status-ok">{{ $ticket->status_label }}</span>
                            @endif
                        </td>
                        <td style="padding:var(--space-3) var(--space-4);font-size:var(--text-sm);color:var(--color-text-muted);font-family:var(--font-mono)">{{ $ticket->created_at->format('d.m.Y H:i') }}</td>
                        <td style="padding:var(--space-3) var(--space-4);text-align:right">
                            <a href="{{ route('customer.support.show', $ticket) }}" class="btn btn-sm btn-secondary" style="padding:var(--space-2) var(--space-3);font-size:var(--text-sm)">{{ __('support.details') }}</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table></div>

            {{ $tickets->links() }}
        @endif
    </div>
</div>
@endsection
