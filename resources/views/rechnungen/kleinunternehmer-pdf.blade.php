<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $rechnung->rechnungsnummer }}</title>
    <style>
        @page { margin: 15mm 20mm 20mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: {{ $tenant->uses_custom_templates ? ($tenant->template_settings['font_size'] ?? 9) : 9 }}pt; color: {{ $tenant->uses_custom_templates ? ($tenant->template_settings['text_color'] ?? '#222222') : '#222' }}; line-height: 1.3; border: 1pt dashed #ccc; padding: 8mm; position: relative; }
        table { width: 100%; border-collapse: collapse; }
        .company-header { height: 27mm; margin-bottom: 5mm; }.company-header td,.company-info td { vertical-align: top; }.logo-block img { max-height: 27mm; width: auto; }
        .company-info { margin-bottom: 5mm; }.main-address { width: 85mm; min-height: 45mm; }.sender { font-size: 7pt; color: #555; white-space: nowrap; overflow: hidden; margin-bottom: 1mm; }.address-line { border: 0; border-top: .5pt solid #888; margin-bottom: 3mm; }.address-text { font-size: 9.5pt; line-height: 1.25; }
        .meta-table td { font-size: 8.5pt; padding: .3mm 0; line-height: 1.1; }.meta-label { color: #555; width: 50%; }.meta-value { font-weight: bold; text-align: right; width: 50%; }.address-title { font-size: 8.5pt; font-weight: 700; }
        h2 { font-size: 18pt; color: #111; margin: 6mm 0 4mm; }.items { margin-top: 4mm; }.items th { text-align: left; font-size: 8.5pt; padding: 2mm 0; border-bottom: 1pt solid #222; }.items td { padding: 2.5mm 0; vertical-align: top; font-size: 8.5pt; }.right { text-align: right; }
        .notice { margin-top: 5mm; padding: 2.5mm; border-left: 1pt solid #888; background: #f7f7f7; font-size: 8.5pt; }.summary-table { width: 45%; float: right; margin-top: 6mm; border-top: 1pt solid #222; border-bottom: 1pt solid #222; text-align: right; }.summary-table td { padding: 1.5mm 0; font-size: 9pt; }.summary-total { font-weight: bold; border-top: .5pt solid #888; }
        .payment-qr { margin-top: 10mm; display: flex; justify-content: space-between; align-items: flex-start; }.payment-details { width: 55%; font-size: 8.5pt; line-height: 1.3; }.payment-details dt { font-weight: 700; margin-top: 2mm; }.payment-details dd { margin: 0 0 3mm; }.payment-qr img { width: 45mm; height: 45mm; padding: 2mm; background: #fff; }.clear { clear: both; }
        .footer { position: fixed; bottom: 0; padding: 2mm 8mm 8mm; left: 0; right: 0; font-size: 7.5pt; color: #555; border-top: .5pt solid #ccc; }.footer table td { vertical-align: top; width: 25%; padding: 0 1mm; }.footer ul { list-style: none; }.footer li { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }.page-number { text-align: right; font-size: 7.5pt; margin-bottom: 1mm; }
    </style>
</head>
<body>
@php
    $logoData = null;
    $logoMime = null;
    $templateSettings = $tenant->uses_custom_templates ? ($tenant->template_settings ?? []) : [];
    $logoPath = !empty($templateSettings['logo_path']) ? storage_path('app/' . $templateSettings['logo_path']) : storage_path('app/public/logo.png');
    if (is_file($logoPath)) {
        $logoData = base64_encode(file_get_contents($logoPath));
        $logoMime = mime_content_type($logoPath);
    }
@endphp

<table class="company-header"><tr><td class="logo-block" style="text-align:right">@if($logoData && $logoMime)<img src="data:{{ $logoMime }};base64,{{ $logoData }}" alt="Logo">@endif</td></tr></table>

<table class="company-info"><tr>
    <td style="width:60%"><div class="main-address"><div class="sender">{{ $tenant->company ?? 'Valola' }}@if($tenant->street) | {{ $tenant->street }}@endif @if($tenant->zip || $tenant->city) | {{ $tenant->zip }} {{ $tenant->city }}@endif @if($tenant->country) | {{ $tenant->country }}@endif</div><hr class="address-line"><div class="address-text">@if($rechnung->kunde_firma){{ $rechnung->kunde_firma }}<br>@endif @if($rechnung->kunde_name){{ $rechnung->kunde_name }}<br>@endif @if($rechnung->kunde_strasse){{ $rechnung->kunde_strasse }}<br>@endif {{ $rechnung->kunde_plz }} {{ $rechnung->kunde_ort }}</div></div></td>
    <td style="width:40%"><table class="meta-table"><tr><td class="meta-label">Rechnungsnr.:</td><td class="meta-value">{{ $rechnung->rechnungsnummer }}</td></tr><tr><td class="meta-label">Referenz:</td><td class="meta-value">{{ $rechnung->auftragsnummer ?? $rechnung->auftrag_nr ?? '-' }}</td></tr><tr><td class="meta-label">Rechnungsdatum:</td><td class="meta-value">{{ $rechnung->datum?->format('d.m.Y') }}</td></tr><tr><td class="meta-label">Fälligkeit:</td><td class="meta-value">{{ $rechnung->faelligkeitsdatum?->format('d.m.Y') }}</td></tr><tr><td class="meta-label">Lieferdatum:</td><td class="meta-value">{{ $rechnung->leistungsdatum?->format('d.m.Y') }}</td></tr></table></td>
</tr></table>

<table><tr><td><div class="address-title">Lieferadresse:</div><div class="address-text">@if($rechnung->kunde_firma){{ $rechnung->kunde_firma }}<br>@endif @if($rechnung->kunde_name){{ $rechnung->kunde_name }}<br>@endif @if($rechnung->kunde_strasse){{ $rechnung->kunde_strasse }}<br>@endif {{ $rechnung->kunde_plz }} {{ $rechnung->kunde_ort }}</div></td></tr></table>

<h2>{{ __('billing.invoice') }}</h2>
<table class="items"><thead><tr><th style="width:48%">Beschreibung</th><th style="width:12%" class="right">Menge</th><th style="width:16%" class="right">Einzelpreis</th>@if($positions->contains(fn($p) => $p->rabatt > 0))<th style="width:8%" class="right">Rabatt</th>@endif<th style="width:24%" class="right">Gesamt</th></tr></thead><tbody>@foreach($positions as $pos)<tr><td>{{ $pos->beschreibung }}@if($pos->notizen)<br><span style="font-size:7.5pt;color:#666;font-style:italic">{{ $pos->notizen }}</span>@endif</td><td class="right">{{ number_format($pos->menge, 2, ',', '.') }} {{ $pos->einheit }}</td><td class="right">{{ number_format($pos->einzelpreis, 2, ',', '.') }} €</td>@if($positions->contains(fn($p) => $p->rabatt > 0))<td class="right">{{ $pos->rabatt > 0 ? number_format($pos->rabatt, 0, ',', '.') . '%' : '—' }}</td>@endif<td class="right">{{ number_format($pos->nettobetrag, 2, ',', '.') }} €</td></tr>@endforeach</tbody></table>

<div class="notice"><strong>{{ __('billing.small_business_notice') }}</strong></div>
<table class="summary-table"><tr><td>{{ __('billing.total_amount') }}</td><td class="right"><strong>{{ number_format($rechnung->bruttobetrag, 2, ',', '.') }} €</strong></td></tr></table>
<div class="payment-qr"><div class="payment-details"><dl><dt>{{ __('billing.payment_reference') }}:</dt><dd>{{ $paymentReference }}<br>{{ __('billing.bank_details') }}: {{ $tenant->iban }}</dd></dl></div>@if($qrCodeDataUri)<div><img src="{{ $qrCodeDataUri }}" alt="{{ __('billing.payment_reference') }}"></div>@endif</div>
<div class="clear"></div>

<div class="footer"><div class="page-number">Seite <span class="page">1</span> von <span class="topage">1</span></div><table><tr><td><ul><li><strong>{{ $tenant->company }}</strong></li><li>{{ $tenant->street }}</li><li>{{ $tenant->zip }} {{ $tenant->city }}</li></ul></td><td><ul><li>{{ $tenant->webseiten ?? $tenant->webseite ?? $tenant->website }}</li><li>{{ $tenant->email }}</li>@if($tenant->telefon)<li>Tel: {{ $tenant->telefon }}</li>@endif</ul></td><td><ul>@if($tenant->steuernummer)<li>St.-Nr.: {{ $tenant->steuernummer }}</li>@endif<li>HRB Nr: {{ $tenant->hrb }}</li></ul></td><td><ul><li>{{ $tenant->bank_name }}</li><li>IBAN: {{ $tenant->iban }}</li></ul></td></tr></table></div>
</body>
</html>
