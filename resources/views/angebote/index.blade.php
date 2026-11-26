@extends('layouts.app')

@section('title', 'Angebote')

@section('content')
<div class="page-header"><div><div class="page-title">Angebote</div><div class="page-subtitle">Angebote erstellen, versenden und nachverfolgen</div></div><a href="{{ route('angebote.create') }}" class="btn btn-primary"><i data-lucide="plus" width="16"></i> Neues Angebot</a></div>
<div class="action-bar"><form method="GET" style="display:flex;gap:var(--space-2)"><input class="inp" name="search" value="{{ request('search') }}" placeholder="Angebotsnr. oder Kunde"><button class="btn btn-secondary btn-sm">Suchen</button></form></div>
<div class="card">
@if($angebote->isEmpty())<div style="padding:var(--space-10);text-align:center;color:var(--color-text-muted)">Noch keine Angebote vorhanden.</div>
@else <div class="table-scroll"><table class="article-table"><thead><tr><th>Nummer</th><th>Kunde</th><th>Gültig bis</th><th>Betrag</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($angebote as $angebot)<tr><td><b>{{ $angebot->angebotsnummer }}</b></td><td>{{ $angebot->kunde_firma ?: $angebot->kunde_name }}</td><td>{{ $angebot->gueltig_bis->format('d.m.Y') }}</td><td>{{ number_format($angebot->bruttobetrag(), 2, ',', '.') }} EUR</td><td><span class="status-badge {{ $angebot->status === 'angenommen' ? 'status-ok' : ($angebot->status === 'entwurf' ? 'status-info' : 'status-pending') }}">{{ str_replace('_', ' ', ucfirst($angebot->status)) }}</span></td><td><a class="btn btn-sm btn-secondary" href="{{ route('angebote.show', $angebot) }}">Details</a></td></tr>@endforeach
</tbody></table></div>{{ $angebote->links() }}@endif
</div>
@endsection
