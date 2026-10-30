@extends('layouts.app')

@section('title', 'Import/Export')

@section('content')
@include('settings._navigation', ['activeSettingsTab' => 'import-export'])

<div class="card" style="width:100%;max-width:none">
    <div class="card-title"><i data-lucide="upload" width="16" height="16"></i> Daten importieren</div>
    <p class="field-hint">CSV hochladen, Spalten zuordnen, Daten prüfen und erst danach importieren. Eine externe ID verhindert Duplikate bei Wiederholungsimporten.</p>
    @if(!isset($preview))
    <form method="POST" action="{{ route('import-export.preview') }}" enctype="multipart/form-data" style="display:flex;gap:var(--space-4);align-items:end;flex-wrap:wrap;margin-top:var(--space-5)">
        @csrf
        <div class="field" style="margin:0"><label for="type">Datenbereich</label><select class="inp" id="type" name="type"><option value="customers">Kunden</option><option value="products">Produkte</option><option value="orders">Aufträge</option></select></div>
        <div class="field" style="margin:0"><label for="file">CSV-Datei</label><input class="inp" id="file" name="file" type="file" accept=".csv,text/csv" required></div>
        <button class="btn btn-primary"><i data-lucide="search-check" width="16" height="16"></i> Vorschau erstellen</button>
    </form>
    @else
    <form method="POST" action="{{ route('import-export.import') }}">
        @csrf
        <div class="alert alert-info" style="margin-top:var(--space-5)">Erkannte Datenzeilen: {{ count($preview['rows']) }}. Ordne jeder CSV-Spalte ein Zielfeld zu. Nicht benötigte Spalten bleiben ignoriert.</div>
        @if(!empty($errors))<div class="alert alert-error" style="margin-top:var(--space-4)">@foreach($errors as $error)<div>{{ $error }}</div>@endforeach</div>@endif
        <div style="overflow-x:auto;margin-top:var(--space-5)"><table class="data-table" style="width:100%"><thead><tr><th>CSV-Spalte</th><th>Zielfeld</th><th>Beispielwert</th></tr></thead><tbody>@foreach($preview['headers'] as $header)<tr><td>{{ $header }}</td><td><select class="inp" name="mapping[{{ $header }}]"><option value="">Ignorieren</option>@foreach(['external_id','kundennummer','name','email','phone','company','street','zip','city','country','artikelnummer','beschreibung','ean','einzelpreis','steuersatz','einheit','status','customer_email','bezeichnung','typ','intervall','faelligkeit_tage','startdatum','menge'] as $field)<option value="{{ $field }}" {{ (($mapping[$header] ?? $preview['mapping'][$header] ?? '') === $field) ? 'selected' : '' }}>{{ $field }}</option>@endforeach</select></td><td>{{ $preview['rows'][0][array_search($header, $preview['headers'], true)] ?? '' }}</td></tr>@endforeach</tbody></table></div>
        @if($validated ?? false)<input type="hidden" name="confirm" value="1"><div class="alert alert-success" style="margin-top:var(--space-4)">Validierung erfolgreich. Beim Bestätigen werden die Daten gespeichert.</div>@endif
        <div style="display:flex;gap:var(--space-3);justify-content:flex-end;margin-top:var(--space-5)"><a class="btn btn-secondary" href="{{ route('import-export.index', ['cancel' => 1]) }}">Abbrechen</a><button class="btn btn-primary"><i data-lucide="check" width="16" height="16"></i> {{ ($validated ?? false) ? 'Import bestätigen' : 'Daten validieren' }}</button></div>
    </form>
    @endif
</div>

<div class="card" style="width:100%;max-width:none;margin-top:var(--space-6)">
    <div class="card-title"><i data-lucide="download" width="16" height="16"></i> Daten exportieren</div>
    <p class="field-hint">Die CSV-Exporte verwenden dieselben Feldnamen wie der Import. DATEV exportiert bestätigte, versendete und bezahlte Rechnungen mit den Standardkonten SKR03 8400/1400.</p>
    <div style="display:flex;gap:var(--space-3);flex-wrap:wrap;margin-top:var(--space-5)">
        @foreach(['customers' => 'Kunden', 'products' => 'Produkte', 'orders' => 'Aufträge', 'invoices' => 'Rechnungen', 'datev' => 'DATEV'] as $type => $label)
        <a href="{{ route('import-export.export', $type) }}" class="btn btn-secondary"><i data-lucide="download" width="16" height="16"></i> {{ $label }}</a>
        @endforeach
    </div>
</div>
@endsection
