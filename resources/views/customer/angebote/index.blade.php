@extends('layouts.customer')

@section('title', 'Meine Angebote')

@section('content')
<div class="page-header">
    <div class="page-title">Meine Angebote</div>
    <div class="page-subtitle">Ihre aktuellen und vergangenen Angebote</div>
</div>

<div class="card">
    @if($angebote->isEmpty())
        <div style="padding:var(--space-10);text-align:center;color:var(--color-text-muted)">Keine Angebote vorhanden.</div>
    @else
        <div class="table-scroll"><table class="article-table">
            <thead><tr><th>Nummer</th><th>Gültig bis</th><th>Betrag</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach($angebote as $angebot)
                    <tr>
                        <td>{{ $angebot->angebotsnummer }}</td>
                        <td>{{ $angebot->gueltig_bis->format('d.m.Y') }}</td>
                        <td>{{ number_format($angebot->bruttobetrag(), 2, ',', '.') }} EUR</td>
                        <td>{{ str_replace('_', ' ', ucfirst($angebot->status)) }}</td>
                        <td>
                            <a class="btn btn-sm btn-secondary" href="{{ route('customer.offers.show', $angebot) }}">Details</a>
                            @if(in_array($angebot->status, ['versendet', 'annahme_ausstehend']))
                                <form method="POST" action="{{ route('customer.offers.accept', $angebot) }}" style="display:inline">
                                    @csrf
                                    <button class="btn btn-sm btn-primary">Annehmen</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        {{ $angebote->links() }}
    @endif
</div>
@endsection
