@extends('layouts.customer')

@section('title', __('crm.dashboard'))

@section('content')
<div class="page-header">
    <div class="page-title">{{ __('crm.dashboard') }}</div>
    <div class="page-subtitle">{{ __('crm.welcome_back', ['name' => $customer->name ?? __('support.customer')]) }}</div>
</div>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-label">{{ __('crm.open_tickets') }}</div>
        <div class="stat-value warning">{{ $openTickets }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">{{ __('support.in_progress') }}</div>
        <div class="stat-value primary">{{ $inProgressTickets }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">{{ __('support.closed') }}</div>
        <div class="stat-value success">{{ $closedTickets }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">{{ __('crm.total') }}</div>
        <div class="stat-value">{{ $openTickets + $inProgressTickets + $closedTickets }}</div>
    </div>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-header"><div style="display:flex;align-items:center;justify-content:space-between;width:100%"><div class="card-title"><i data-lucide="file-check-2" width="16" height="16"></i> Aktuelle Angebote</div><a href="{{ route('customer.offers.index') }}" class="btn btn-sm btn-secondary">{{ __('crm.show_all') }}</a></div></div>
    <div class="card-body" style="padding:0">
        @if($recentOffers->isNotEmpty())
        <div class="table-scroll"><table class="article-table"><thead><tr><th>Nummer</th><th>Gültig bis</th><th>Betrag</th><th>Status</th><th></th></tr></thead><tbody>@foreach($recentOffers as $offer)<tr><td><b>{{ $offer->angebotsnummer }}</b></td><td>{{ $offer->gueltig_bis->format('d.m.Y') }}</td><td>{{ number_format($offer->bruttobetrag(), 2, ',', '.') }} EUR</td><td>{{ str_replace('_', ' ', ucfirst($offer->status)) }}</td><td style="text-align:right"><a href="{{ route('customer.offers.show', $offer) }}" class="btn btn-sm btn-secondary">Details</a></td></tr>@endforeach</tbody></table></div>
        @else <div style="text-align:center;padding:var(--space-8) 0;color:var(--color-text-faint)">Keine Angebote vorhanden.</div>@endif
    </div>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-header">
        <div style="display:flex;align-items:center;justify-content:space-between;width:100%">
            <div class="card-title"><i data-lucide="receipt-text" width="16" height="16"></i> {{ __('crm.recent_invoices') }}</div>
            <a href="{{ route('customer.invoices.index') }}" class="btn btn-sm btn-secondary">{{ __('crm.show_all') }}</a>
        </div>
    </div>
    <div class="card-body" style="padding:0">
        @if($recentInvoices->isNotEmpty())
        <div class="table-scroll"><table class="article-table">
            <thead><tr><th>Nummer</th><th>Datum</th><th>Betrag</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach($recentInvoices as $invoice)
                <tr>
                    <td class="article-sku"><b>{{ $invoice->rechnungsnummer }}</b></td>
                    <td>{{ $invoice->datum?->format('d.m.Y') ?? '—' }}</td>
                    <td><b>{{ $invoice->betrag_formatted }}</b></td>
                    <td><span class="status-badge {{ $invoice->statusBadgeClass() }}">{{ $invoice->statusLabel() }}</span></td>
                    <td style="text-align:right"><a href="{{ route('customer.invoices.show', $invoice) }}" class="btn btn-sm btn-secondary">Details</a></td>
                </tr>
                @endforeach
            </tbody>
        </table></div>
        @else
        <div style="text-align:center;padding:var(--space-8) 0;color:var(--color-text-faint)">{{ __('crm.no_invoices') }}</div>
        @endif
    </div>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-header">
        <div style="display:flex;align-items:center;justify-content:space-between;width:100%">
            <div class="card-title">
                <i data-lucide="headphones" width="16" height="16"></i> {{ __('crm.recent_tickets') }}
            </div>
            <a href="{{ route('customer.support.index') }}" class="btn btn-sm btn-secondary">{{ __('crm.show_all') }}</a>
        </div>
    </div>
    <div class="card-body" style="padding:0">
        @if($recentTickets->isNotEmpty())
        <div class="table-scroll"><table class="article-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>{{ __('support.subject') }}</th><th>{{ __('support.status') }}</th><th>{{ __('support.priority') }}</th><th>{{ __('support.created') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentTickets as $ticket)
                <tr>
                    <td class="article-sku">#{{ $ticket->id }}</td>
                    <td><b>{{ $ticket->subject }}</b></td>
                    <td>
                        @if($ticket->status === 'open')
                            <span class="status-badge status-warn">{{ $ticket->status_label }}</span>
                        @elseif($ticket->status === 'in_progress')
                            <span class="status-badge status-info">{{ $ticket->status_label }}</span>
                        @else
                            <span class="status-badge status-ok">{{ $ticket->status_label }}</span>
                        @endif
                    </td>
                    <td>
                        @if($ticket->priority === 'high')
                            <span class="status-badge status-error">{{ $ticket->priority }}</span>
                        @elseif($ticket->priority === 'low')
                            <span class="status-badge status-info">{{ $ticket->priority }}</span>
                        @else
                            <span class="status-badge status-pending">{{ $ticket->priority }}</span>
                        @endif
                    </td>
                    <td class="article-sku">{{ $ticket->created_at->format('d.m.Y H:i') }}</td>
                    <td style="text-align:right">
                        <a href="{{ route('customer.support.show', $ticket) }}" class="btn btn-sm btn-secondary">{{ __('support.details') }}</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table></div>
        @else
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
            <i data-lucide="inbox" width="48" height="48" style="margin-bottom:var(--space-3);opacity:0.5"></i>
            <p style="font-size:var(--text-lg);margin-bottom:var(--space-2)">{{ __('support.no_tickets') }}</p>
            <a href="{{ route('customer.support.create') }}" class="btn btn-primary">
                <i data-lucide="plus" width="16" height="16"></i> {{ __('support.first_ticket') }}
            </a>
        </div>
        @endif
    </div>
</div>

<div style="margin-top:var(--space-6);display:flex;gap:var(--space-3);flex-wrap:wrap">
    <a href="{{ route('customer.profile.edit') }}" class="btn btn-primary">
        <i data-lucide="pencil" width="16" height="16"></i> {{ __('crm.profile') }}
    </a>
    <a href="{{ route('customer.support.create') }}" class="btn btn-secondary">
        <i data-lucide="plus" width="16" height="16"></i> {{ __('support.new_ticket') }}
    </a>
</div>
@endsection
