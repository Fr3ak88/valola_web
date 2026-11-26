@extends('layouts.app')

@section('title', 'OneTimeLink')

@section('content')
<div class="page-header"><div style="display:flex;align-items:center;justify-content:space-between;gap:var(--space-4);flex-wrap:wrap"><div><div class="page-title">OneTimeLink</div><div class="page-subtitle">Passwörter und vertrauliche Daten sicher genau einmal teilen.</div></div><a href="{{ route('otl.create') }}" class="btn btn-primary"><i data-lucide="plus" width="16" height="16"></i> OneTimeLink erstellen</a></div></div>
<div class="card">
    @if(session('share_url'))
        <div class="document-share-result">
            <strong>OneTimeLink erstellt</strong>
            <div class="mobile-stack" style="display:flex;align-items:flex-start;gap:var(--space-3);margin-top:var(--space-3)">
                <a href="{{ session('share_url') }}" style="min-width:0;overflow-wrap:anywhere;word-break:break-word" rel="noreferrer">{{ session('share_url') }}</a>
                <button type="button" class="btn btn-sm btn-secondary" data-copy-url="{{ session('share_url') }}" onclick="copyOneTimeLink(this)">Kopieren</button>
            </div>
            <div class="field-hint">Der Link zeigt die Daten nur einmal und verfällt zum gewählten Zeitpunkt.</div>
        </div>
    @endif
    @forelse($links as $link)
        <div class="document-row mobile-stack"><div class="document-icon"><i data-lucide="key-round" width="20" height="20"></i></div><div class="document-details"><strong>{{ $link->title }}</strong><span>{{ \App\Models\OneTimeLink\OneTimeLink::CATEGORIES[$link->category] }} · {{ $link->guest_name ?: ($link->guest_email ?: 'Kein Gast hinterlegt') }} · gültig bis {{ $link->expires_at->format('d.m.Y H:i') }} · {{ $link->used_at ? 'Verwendet am '.$link->used_at->format('d.m.Y H:i') : ($link->revoked_at ? 'Widerrufen am '.$link->revoked_at->format('d.m.Y H:i') : ($link->expires_at->isPast() ? 'Abgelaufen' : 'Aktiv')) }}</span>@if($link->guest_email)<span>E-Mail: {{ $link->guest_email }}{{ $link->sent_at ? ' · versendet am '.$link->sent_at->format('d.m.Y H:i') : '' }}</span>@endif</div>@if($link->isAvailable())<form method="POST" action="{{ route('otl.revoke', $link) }}" onsubmit="return confirm('OneTimeLink wirklich widerrufen?')">@csrf<button class="btn btn-sm btn-secondary" type="submit">Widerrufen</button></form>@endif<form method="POST" action="{{ route('otl.destroy', $link) }}" onsubmit="return confirm('OneTimeLink wirklich löschen?')">@csrf @method('DELETE')<button class="btn btn-sm btn-ghost" type="submit">Löschen</button></form></div>
    @empty
        <div class="kb-empty">Noch keine OneTimeLinks erstellt.</div>
    @endforelse
    <div style="margin-top:var(--space-5)">{{ $links->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
function copyOneTimeLink(button) {
    var text = button.dataset.copyUrl;
    var done = function () {
        button.textContent = 'Kopiert';
        setTimeout(function () { button.textContent = 'Kopieren'; }, 2000);
    };

    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(done);
        return;
    }

    var input = document.createElement('input');
    input.value = text;
    document.body.appendChild(input);
    input.select();
    document.execCommand('copy');
    input.remove();
    done();
}
</script>
@endpush
