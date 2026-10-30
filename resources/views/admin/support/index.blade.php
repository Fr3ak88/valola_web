@extends('layouts.admin')

@section('title', 'Support Tickets')

@section('content')
<div class="page-header">
    <div class="page-title">Support Tickets</div>
    <div class="page-subtitle">Alle Support-Anfragen aus den Mandanten</div>
</div>

<div class="action-bar">
    <div class="action-bar-left">
        <span class="article-sku">{{ $tickets->total() }} Ticket(s)</span>
    </div>
</div>

<div class="card">
    @if($tickets->isEmpty())
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
            Noch keine Support-Tickets vorhanden.
        </div>
    @else
            <table class="article-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Betreff</th>
                        <th>Kunde</th>
                        <th>Firma</th>
                        <th>Kategorie</th>
                        <th>Priorit&auml;t</th>
                        <th>Status</th>
                        <th>Erstellt</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tickets as $ticket)
                    <tr>
                        <td class="text-muted">#{{ $ticket->id }}</td>
                        <td><a href="{{ route('admin.support.show', ['tenant' => $ticket->tenant_id, 'ticketId' => $ticket->id]) }}" style="color:var(--color-text);text-decoration:none"><b>{{ $ticket->subject }}</b></a></td>
                        <td>{{ $ticket->customer_email }}</td>
                        <td class="text-muted">{{ $ticket->tenant_name }}</td>
                        <td>
                            <span class="badge badge-secondary">{{ $ticket->category }}</span>
                        </td>
                        <td>
                            @if($ticket->priority === 'high')
                                <span class="badge badge-danger">{{ $ticket->priority }}</span>
                            @elseif($ticket->priority === 'low')
                                <span class="badge badge-info">{{ $ticket->priority }}</span>
                            @else
                                <span class="badge badge-secondary">{{ $ticket->priority }}</span>
                            @endif
                        </td>
                        <td>
                            @if($ticket->status === 'open')
                                <span class="badge badge-warning">{{ $ticket->status_label }}</span>
                            @elseif($ticket->status === 'in_progress')
                                <span class="badge badge-info">{{ $ticket->status_label }}</span>
                            @else
                                <span class="badge badge-success">{{ $ticket->status_label }}</span>
                            @endif
                        </td>
                        <td class="text-muted"><time datetime="{{ $ticket->created_at_iso }}" data-local-time>{{ $ticket->created_at_formatted }}</time></td>
                        <td>
                            <a href="{{ route('admin.support.show', ['tenant' => $ticket->tenant_id, 'ticketId' => $ticket->id]) }}" class="btn btn-sm btn-secondary">Details</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

        <div style="margin:var(--space-4)">{{ $tickets->links() }}</div>
    @endif
</div>
@endsection
