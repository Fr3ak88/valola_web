@extends('layouts.app')

@section('title', 'OneTimeLink')

@section('content')
<div class="page-header">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:var(--space-4);flex-wrap:wrap">
        <div><h1 class="page-title">OneTimeLink</h1><p class="page-subtitle">Inhalte werden Ende-zu-Ende verschlüsselt. Der Schlüssel ist nur Teil des Links und wird nicht gespeichert.</p></div>
        <div style="display:flex;gap:var(--space-2);flex-wrap:wrap"><a class="btn btn-primary" href="{{ route('otl.encrypted.create') }}"><i data-lucide="link" width="16"></i> Neuer Link</a><a class="btn btn-secondary" href="{{ route('otl.encrypted.requests.create') }}"><i data-lucide="mail-plus" width="16"></i> Neuer Gästelink</a></div>
    </div>
</div>
@if(session('status'))<div class="alert alert-success"><i data-lucide="check-circle" width="18"></i><div>{{ session('status') }}</div></div>@endif
<div class="project-tabs"><a class="project-tab {{ $kind === \App\Enums\OtlKind::Link ? 'active' : '' }}" href="{{ route('otl.encrypted.index') }}">OneTimeLinks</a><a class="project-tab {{ $kind === \App\Enums\OtlKind::Request ? 'active' : '' }}" href="{{ route('otl.encrypted.index', ['kind' => 'request']) }}">Gästelinks</a></div>
<div class="card">
@forelse($secrets as $secret)
    @php($status = $secret->status())
    <div class="document-row mobile-stack" style="align-items:center">
        <div class="document-icon"><i data-lucide="{{ $kind === \App\Enums\OtlKind::Link ? 'lock-keyhole' : 'inbox' }}" width="18"></i></div>
        <div class="document-details"><strong>{{ $secret->label ?: 'Ohne Bezeichnung' }}</strong><span>@if($showCreator){{ $secret->user?->name ?? 'Unbekannt' }} · @endif Erstellt <time datetime="{{ $secret->created_at->toIso8601String() }}" data-local-time>{{ $secret->created_at->format('d.m.Y H:i') }}</time> · gültig bis <time datetime="{{ $secret->expires_at->toIso8601String() }}" data-local-time>{{ $secret->expires_at->format('d.m.Y H:i') }}</time></span></div>
        <span class="status-badge {{ $status->isActive() ? 'status-ok' : 'status-pending' }}">{{ $status->label() }}</span>
        <div style="display:flex;gap:var(--space-2);flex-wrap:wrap">@if($kind === \App\Enums\OtlKind::Request && $secret->user_id === auth()->id() && $status === \App\Enums\OtlStatus::Answered)<a class="btn btn-sm btn-primary" href="{{ route('otl.encrypted.requests.show', $secret) }}">Antwort abrufen</a>@elseif($kind === \App\Enums\OtlKind::Request && $status === \App\Enums\OtlStatus::Waiting)<button class="btn btn-sm btn-secondary" type="button" data-copy="{{ $secret->publicUrl() }}">Gästelink kopieren</button>@endif @if($status->isActive())<form method="POST" action="{{ route('otl.encrypted.destroy', $secret) }}" onsubmit="return confirm('Inhalt jetzt endgültig löschen?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit">Löschen</button></form>@endif</div>
    </div>
@empty
    <div class="kb-empty">{{ $kind === \App\Enums\OtlKind::Link ? 'Noch keine OneTimeLinks erstellt.' : 'Noch keine Gästelinks erstellt.' }}</div>
@endforelse
</div>
{{ $secrets->links() }}
@if($kind === \App\Enums\OtlKind::Link)<p class="field-hint">Der Link selbst kann nicht erneut angezeigt werden, weil sein Schlüssel nie gespeichert wird.</p>@endif
@push('scripts')<script>document.querySelectorAll('[data-copy]').forEach((button)=>button.addEventListener('click',async()=>{await navigator.clipboard.writeText(button.dataset.copy);button.textContent='Kopiert';}));</script>@endpush
@endsection
