@extends('layouts.customer')

@section('title', $angebot->angebotsnummer)

@section('content')
<div class="page-header">
    <div>
        <a href="{{ route('customer.offers.index') }}" class="btn btn-sm btn-secondary" style="margin-bottom:var(--space-3)">Zurück zu meinen Angeboten</a>
        <div class="page-title">{{ $angebot->angebotsnummer }}</div>
        <div class="page-subtitle">Gültig bis {{ $angebot->gueltig_bis->format('d.m.Y') }}</div>
    </div>
    <a class="btn btn-secondary" href="{{ route('customer.offers.pdf', $angebot) }}">PDF herunterladen</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2">
        <div class="card">
            <div class="card-header"><div class="card-title">Leistungen</div></div>
            <div class="card-body">
                <table class="article-table">
                    <thead><tr><th>Beschreibung</th><th>Menge</th><th>Betrag</th></tr></thead>
                    <tbody>
                        @foreach($angebot->positions as $position)
                            <tr>
                                <td>
                                    <b>{{ $position->beschreibung }}</b>
                                    @if($position->notizen)<br><small>{{ $position->notizen }}</small>@endif
                                </td>
                                <td>{{ number_format($position->menge, 2, ',', '.') }} {{ $position->einheit }}</td>
                                <td>{{ number_format($position->nettobetrag, 2, ',', '.') }} EUR</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card-header"><div class="card-title">Zusammenfassung</div></div>
            <div class="card-body">
                <span class="status-badge status-info">{{ str_replace('_', ' ', ucfirst($angebot->status)) }}</span>
                <div style="margin-top:var(--space-5);padding-top:var(--space-4);border-top:1px solid var(--color-divider)">
                    <small>Gesamtbetrag</small>
                    <div style="font-size:1.5rem;font-weight:700;margin-top:var(--space-1)">{{ number_format($angebot->bruttobetrag(), 2, ',', '.') }} EUR</div>
                </div>
            </div>
        </div>

        @if(in_array($angebot->status, ['versendet', 'annahme_ausstehend']))
            <div class="card">
                <div class="card-header"><div class="card-title">Ihre Entscheidung</div></div>
                <div class="card-body">
                    <p style="margin-top:0">Nach der Annahme erhalten Sie eine E-Mail zur verbindlichen Bestätigung.</p>
                    <form method="POST" action="{{ route('customer.offers.accept', $angebot) }}">
                        @csrf
                        <button class="btn btn-primary offer-decision-button">Angebot annehmen</button>
                    </form>
                    <button type="button" class="btn btn-danger offer-decision-button" style="margin-top:var(--space-3)" onclick="document.getElementById('decline-offer-modal').classList.add('open')">Angebot ablehnen</button>
                </div>
            </div>

            <div id="decline-offer-modal" class="offer-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="decline-offer-title" onclick="if(event.target===this)this.classList.remove('open')">
                <div class="offer-modal-card">
                    <div class="card-title" id="decline-offer-title">Angebot wirklich ablehnen?</div>
                    <p>Diese Entscheidung kann nicht rückgängig gemacht werden.</p>
                    <div class="offer-modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="document.getElementById('decline-offer-modal').classList.remove('open')">Abbrechen</button>
                        <form method="POST" action="{{ route('customer.offers.decline', $angebot) }}">
                            @csrf
                            <button class="btn btn-danger">Angebot ablehnen</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

<style>
.offer-modal-overlay { display:none; position:fixed; inset:0; z-index:100; align-items:center; justify-content:center; padding:var(--space-6); background:rgba(0,0,0,.5); backdrop-filter:blur(4px); }
.offer-modal-overlay.open { display:flex; }
.offer-modal-card { width:100%; max-width:28rem; padding:var(--space-6); border:1px solid var(--color-border); border-radius:var(--radius-xl); background:var(--color-surface); box-shadow:var(--shadow-lg); }
.offer-modal-card p { color:var(--color-text-muted); }
.offer-modal-actions { display:flex; justify-content:flex-end; gap:var(--space-3); margin-top:var(--space-5); }
.offer-decision-button { width:12rem; justify-content:center; font-size:1rem; }
</style>
@endsection
