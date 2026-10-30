@extends('layouts.app')

@section('title', $angebot->angebotsnummer)

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ $angebot->angebotsnummer }}</div>
        <div class="page-subtitle">{{ $angebot->kunde_firma ?: $angebot->kunde_name }} · gültig bis {{ $angebot->gueltig_bis->format('d.m.Y') }}</div>
    </div>
    <a href="{{ route('angebote.index') }}" class="btn btn-secondary">Zurück</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2">
        <div class="card">
            <div class="card-header"><div class="card-title">Positionen</div></div>
            <div class="card-body">
                <table class="article-table">
                    <thead><tr><th>#</th><th>Beschreibung</th><th>Menge</th><th>Einzelpreis</th><th>Netto</th></tr></thead>
                    <tbody>
                        @foreach($angebot->positions as $position)
                            <tr>
                                <td>{{ $position->position }}</td>
                                <td>{{ $position->beschreibung }}@if($position->notizen)<br><small>{{ $position->notizen }}</small>@endif</td>
                                <td>{{ number_format($position->menge, 2, ',', '.') }} {{ $position->einheit }}</td>
                                <td>{{ number_format($position->einzelpreis, 2, ',', '.') }} EUR</td>
                                <td>{{ number_format($position->nettobetrag, 2, ',', '.') }} EUR</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Revisionsprotokoll</div></div>
            <div class="card-body">
                @foreach($angebot->ereignisse as $event)
                    <div style="padding:var(--space-2) 0;border-bottom:1px solid var(--color-divider)">
                        <b>{{ str_replace('_', ' ', ucfirst($event->typ)) }}</b><br>
                        <small>{{ $event->ereignet_am->format('d.m.Y H:i:s T') }} · {{ $event->event_hash }}</small>
                    </div>
                @endforeach
            </div>
        </div>
        @include('components.documents', ['documentable' => $angebot, 'documentableType' => 'offer', 'customerId' => $angebot->customer_id])
    </div>

    <div>
        <div class="card">
            <div class="card-header"><div class="card-title">Status</div></div>
            <div class="card-body">
                <span class="status-badge status-info">{{ str_replace('_', ' ', ucfirst($angebot->status)) }}</span>
                <p>Brutto: <b>{{ number_format($angebot->bruttobetrag(), 2, ',', '.') }} EUR</b></p>
                @if($angebot->auftrag)
                    <a class="btn btn-secondary btn-sm" href="{{ route('auftraege.show', $angebot->auftrag) }}">Erstellten Auftrag öffnen</a>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Aktionen</div></div>
            <div class="card-body">
                @if($angebot->canBeSent())
                    <form method="POST" action="{{ route('angebote.send', $angebot) }}">
                        @csrf
                        <div class="field">
                            <label class="form-label">Empfänger</label>
                            <input class="form-input" type="email" name="email" value="{{ $angebot->kunde_email }}" required>
                        </div>
                        <button class="btn btn-primary">{{ $angebot->status === 'widerrufen' ? 'Erneut versenden' : 'Angebot versenden' }}</button>
                    </form>
                @elseif(! $angebot->isFinal())
                    <form method="POST" action="{{ route('angebote.revoke', $angebot) }}">
                        @csrf
                        <button class="btn btn-danger">Angebot widerrufen</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
