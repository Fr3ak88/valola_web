@extends('layouts.admin')

@section('title', 'Ticket #' . $ticket->id)

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Ticket #{{ $ticket->id }}</div>
        <div class="page-subtitle">{{ $ticket->subject }}</div>
    </div>
    <a href="{{ route('admin.support.index') }}" class="btn btn-secondary">
        <i data-lucide="arrow-left" width="16" height="16"></i> Zur&uuml;ck
    </a>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-header">
        <div class="card-title">Ticket-Details</div>
        <div style="display:flex;gap:var(--space-2);margin-top:var(--space-2)">
            <span class="badge @if($ticket->status === 'open') badge-warning @elseif($ticket->status === 'in_progress') badge-info @else badge-success @endif">
                {{ $ticket->status_label }}
            </span>
            <span class="badge @if($ticket->priority === 'high') badge-danger @elseif($ticket->priority === 'low') badge-info @else badge-secondary @endif">
                {{ $ticket->priority }}
            </span>
            <span class="badge badge-secondary">{{ $ticket->category }}</span>
        </div>
    </div>
    <div class="card-body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:var(--space-4)">
        <div class="field">
            <label>Kunde</label>
            <input type="text" class="inp" value="{{ $ticket->customer_email }}" readonly>
        </div>
        <div class="field">
            <label>E-Mail</label>
            <input type="email" class="inp" value="{{ $ticket->customer_email }}" readonly>
        </div>
        <div class="field">
            <label>Firma</label>
            <input type="text" class="inp" value="{{ $ticket->tenant_name }}" readonly>
        </div>
        <div class="field">
            <label>Kategorie</label>
            <input type="text" class="inp" value="{{ $ticket->category }}" readonly>
        </div>
        <div class="field">
            <label>Priorit&auml;t</label>
            <input type="text" class="inp" value="{{ $ticket->priority }}" readonly>
        </div>
        <div class="field">
            <label>Erstellt</label>
            <div class="inp"><time datetime="{{ $ticket->created_at_iso }}" data-local-time>{{ $ticket->created_at_formatted }}</time></div>
        </div>
    </div>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-title"><i data-lucide="history" width="16" height="16"></i> Verlauf</div>
    <div class="chat-container" style="display:flex;flex-direction:column;gap:var(--space-4);padding:var(--space-4);max-height:60vh;overflow-y:auto">
        <div class="chat-message customer" style="display:flex;gap:var(--space-3)">
            <div class="avatar" style="width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:var(--text-xs);font-weight:600;color:#fff;background:var(--color-primary);flex-shrink:0">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($ticket->customer_email, 0, 1)) }}</div>
            <div class="message-bubble" style="flex:1;max-width:80%;padding:var(--space-3) var(--space-4);border-radius:var(--radius-lg);border-top-left-radius:0;background:var(--color-primary-highlight);border:1px solid var(--color-primary)">
                <div class="message-header" style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-2);font-size:var(--text-xs);color:var(--color-text-muted)"><span class="font-medium" style="color:var(--color-primary)">{{ $ticket->customer_email }}</span><span><time datetime="{{ $ticket->created_at_iso }}" data-local-time>{{ $ticket->created_at_formatted }}</time></span></div>
                <div style="white-space:pre-wrap;line-height:1.6">{{ $ticket->message }}</div>
            </div>
        </div>
        @foreach($ticket->messages as $message)
            <div class="chat-message agent" style="display:flex;gap:var(--space-3);flex-direction:row-reverse">
                <div class="avatar" style="width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:var(--text-xs);font-weight:600;color:#fff;background:var(--color-success);flex-shrink:0">S</div>
                <div class="message-bubble" style="flex:1;max-width:80%;padding:var(--space-3) var(--space-4);border-radius:var(--radius-lg);border-top-right-radius:0;background:var(--color-success-highlight);border:1px solid var(--color-success)">
                    <div class="message-header" style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-2);font-size:var(--text-xs);color:var(--color-text-muted)"><span class="font-medium" style="color:var(--color-success)">{{ $message->author_name }}</span><span><time datetime="{{ $message->created_at_iso }}" data-local-time>{{ $message->created_at_formatted }}</time></span></div>
                    <div style="white-space:pre-wrap;line-height:1.6">{{ $message->message }}</div>
                </div>
            </div>
        @endforeach
    </div>
</div>

@if($ticket->status !== 'closed')
<div class="card" style="margin-top:var(--space-6)">
    <div class="card-title"><i data-lucide="send" width="16" height="16"></i> Antworten</div>
    <form method="POST" action="{{ route('admin.support.reply', ['tenant' => $tenant->id, 'ticketId' => $ticket->id]) }}">
        @csrf
        <div class="field">
            <label for="message">Antwort</label>
            <textarea id="message" name="message" class="inp" rows="5" placeholder="Antwort an den Ticket-Ersteller..." required>{{ old('message') }}</textarea>
            @error('message')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary"><i data-lucide="send" width="16" height="16"></i> Antwort speichern</button>
    </form>
</div>
@endif

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-header">
        <div class="card-title">Status &auml;ndern</div>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.support.update-status', ['tenant' => $tenant->id, 'ticketId' => $ticket->id]) }}">
            @csrf
            @method('PUT')
            <select name="status" class="inp" style="max-width:200px">
                <option value="open" {{ $ticket->status === 'open' ? 'selected' : '' }}>Offen</option>
                <option value="in_progress" {{ $ticket->status === 'in_progress' ? 'selected' : '' }}>In Bearbeitung</option>
                <option value="closed" {{ $ticket->status === 'closed' ? 'selected' : '' }}>Geschlossen</option>
            </select>
            <button type="submit" class="btn btn-primary" style="margin-top:var(--space-4)">Aktualisieren</button>
        </form>
    </div>
</div>

@endsection
