@extends('layouts.app')

@section('title', 'Druckvorlagen')

@section('content')
@include('settings._navigation', ['activeSettingsTab' => 'templates'])

@php
    $settings = $tenant->template_settings ?? [];
    $renderer = app(\App\Services\Billing\TemplateRenderer::class);
    $logoPreview = '';
    if (!empty($settings['logo_path'])) {
        $logoPath = storage_path('app/' . $settings['logo_path']);
        if (is_file($logoPath)) {
            $logoPreview = 'data:' . mime_content_type($logoPath) . ';base64,' . base64_encode(file_get_contents($logoPath));
        }
    }
    $previewTenant = [
        'company' => $tenant->company ?: $tenant->name,
        'street' => $tenant->street,
        'zip' => $tenant->zip,
        'city' => $tenant->city,
        'country' => $tenant->country,
        'email' => $tenant->email,
        'phone' => $tenant->telefon,
        'website' => $tenant->webseiten ?? $tenant->webseite ?? $tenant->website,
        'vatId' => $tenant->ust_id ?? $tenant->vat_id,
        'taxNumber' => $tenant->steuernummer,
        'hrb' => $tenant->hrb,
        'bankName' => $tenant->bank_name,
        'iban' => $tenant->iban,
    ];
    $previewLabels = [
        'invoice' => __('billing.invoice'),
        'order' => __('billing.order'),
        'invoiceNumber' => __('billing.invoice_number'),
        'orderNumber' => __('billing.order_number'),
        'reference' => __('billing.reference'),
        'invoiceDate' => __('billing.invoice_date'),
        'dueDate' => __('billing.due_date'),
        'serviceDate' => __('billing.service_date'),
        'serviceAddress' => __('billing.service_address'),
        'description' => __('billing.description'),
        'quantity' => __('billing.quantity'),
        'unitPrice' => __('billing.unit_price'),
        'vat' => __('billing.vat'),
        'netAmount' => __('billing.net_amount'),
        'totalAmount' => __('billing.total_amount'),
        'grossAmount' => __('billing.gross_amount'),
        'paymentReference' => __('billing.payment_reference'),
        'bankDetails' => __('billing.bank_details'),
        'customer' => __('billing.customer'),
    ];
@endphp
<style>
    .template-list { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:var(--space-5); }
    .logo-settings { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:var(--space-5); margin-bottom:var(--space-5); }
    .logo-preview-box { display:flex; align-items:center; justify-content:center; min-height:11rem; background:#fff; }
    .logo-preview-box img { max-width:100%; max-height:9rem; object-fit:contain; }
    .template-preview { min-height:10rem; padding:var(--space-5); border:1px solid var(--color-border); border-radius:var(--radius-md); background:var(--color-surface); color:var(--color-text); cursor:pointer; text-align:left; }
    .template-preview:hover { border-color:var(--color-primary); box-shadow:var(--shadow-sm); }
    .template-editor-header { display:flex; align-items:flex-start; justify-content:space-between; gap:var(--space-4); margin-bottom:var(--space-4); }
    .template-workspace { display:grid; grid-template-columns:minmax(0, 1fr) minmax(0, 1fr); gap:var(--space-5); align-items:start; }
    .template-source { height:72rem; font-family:ui-monospace,monospace; font-size:.8rem; line-height:1.45; }
    .template-live-preview { width:100%; height:72rem; border:1px solid var(--color-border); border-radius:var(--radius-md); background:#fff; }
    .template-modal { position:fixed; inset:0; z-index:100; display:none; align-items:center; justify-content:center; padding:var(--space-5); background:rgba(14, 24, 25, .55); }
    .template-modal.open { display:flex; }
    .template-dialog { width:min(110rem, 100%); max-height:calc(100vh - 3rem); overflow:auto; padding:var(--space-6); border-radius:var(--radius-lg); background:var(--color-surface); box-shadow:var(--shadow-lg); }
    @media (max-width:700px) { .template-list, .template-workspace, .logo-settings { grid-template-columns:1fr; } .template-editor-header { align-items:stretch; flex-direction:column; } .template-source, .template-live-preview { height:24rem; } }
</style>

<form method="POST" action="{{ route('template-settings.update') }}" enctype="multipart/form-data" id="template-form">
    @csrf
    @method('PUT')
    <div class="card" style="margin-bottom:var(--space-5)">
        <div class="card-title"><i data-lucide="layout-template" width="16" height="16"></i> Vorlagen verwenden</div>
        <p class="field-hint" style="margin:var(--space-3) 0 var(--space-4)">Standardvorlagen verwenden die bisherige Gestaltung. Eigene Vorlagen gelten ausschließlich für diesen Tenant, sowohl für PDFs als auch für Versand-E-Mails.</p>
        <label style="display:flex;align-items:center;gap:var(--space-3)"><input type="radio" name="uses_custom_templates" value="0" @checked(!old('uses_custom_templates', $tenant->uses_custom_templates))> Standardvorlagen</label>
        <label style="display:flex;align-items:center;gap:var(--space-3);margin-top:var(--space-3)"><input type="radio" name="uses_custom_templates" value="1" @checked(old('uses_custom_templates', $tenant->uses_custom_templates))> Eigene Vorlagen</label>
    </div>

    <div class="logo-settings">
        <div class="card">
            <div class="card-title">Logo hochladen</div>
            <div class="field" style="margin-top:var(--space-4)"><label>Logo-Datei</label><input id="template-logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" style="display:none"><label for="template-logo" class="btn btn-secondary"><i data-lucide="upload" width="16" height="16"></i> Logo hochladen</label>@if(!empty($settings['logo_path']))<small class="field-hint" style="display:block;margin-top:var(--space-3)">Eigenes Logo hinterlegt</small>@endif</div>
        </div>
        <div class="card logo-preview-box">
            <img id="template-logo-preview" src="{{ $logoPreview }}" alt="Logo-Vorschau" style="display:{{ $logoPreview ? 'block' : 'none' }}">
            <span id="template-logo-placeholder" class="field-hint" style="display:{{ $logoPreview ? 'none' : 'block' }}">Noch kein Logo ausgewählt</span>
        </div>
    </div>
    <div class="template-list">
        @foreach(['invoice_pdf' => ['Rechnungs-PDF', 'invoice_note'], 'order_pdf' => ['Auftrags-PDF', 'order_note'], 'invoice_email' => ['Rechnungs-E-Mail', 'invoice_email_intro'], 'order_email' => ['Auftrags-E-Mail', 'order_email_intro']] as $key => [$label, $noteKey])
            <button type="button" class="template-preview" data-template="{{ $key }}">
                <div class="card-title">{{ $label }}</div>
                <div class="field-hint" style="margin-top:var(--space-3)">Eigene Vorlage bearbeiten</div>
            </button>
        @endforeach
    </div>
    <div class="card" style="margin-top:var(--space-5)">
        <div class="card-title">E-Mail-Fußzeile</div>
        <div class="field" style="margin-top:var(--space-4)"><label for="email_footer">Inhalt für <code>{email_footer}</code></label><textarea class="inp" id="email_footer" name="email_footer" rows="2">{{ old('email_footer', $settings['email_footer'] ?? '') }}</textarea></div>
        <p class="field-hint">Verfügbare Platzhalter: <code>{company}</code>, <code>{company_address}</code>, <code>{logo}</code>, <code>{document_title}</code>, <code>{document_number}</code>, <code>{document_date}</code>, <code>{recipient}</code>, <code>{greeting}</code> (nur E-Mails), <code>{items}</code>, <code>{net_total}</code>, <code>{gross_total}</code>, <code>{note}</code>, <code>{email_footer}</code>.</p>
    </div>
    <div style="margin-top:var(--space-5)"><button type="submit" class="btn btn-primary"><i data-lucide="save" width="16" height="16"></i> Vorlagen speichern</button></div>

    <div class="template-modal" id="template-modal" role="dialog" aria-modal="true">
        <div class="template-dialog">
            @foreach(['invoice_pdf' => ['Rechnungs-PDF', 'invoice_note'], 'order_pdf' => ['Auftrags-PDF', 'order_note'], 'invoice_email' => ['Rechnungs-E-Mail', 'invoice_email_intro'], 'order_email' => ['Auftrags-E-Mail', 'order_email_intro']] as $key => [$label, $noteKey])
            <section class="template-editor" data-template-editor="{{ $key }}" hidden>
                <div class="template-editor-header"><div><div class="card-title">{{ $label }}</div><div class="field-hint">Standardvorlage als Ausgangspunkt, individuell für diesen Tenant anpassbar.</div></div><button type="button" class="btn btn-secondary template-reset" data-editor="{{ $key }}">Standardvorlage übernehmen</button></div>
                <div class="template-workspace">
                    <div class="field template-code" data-editor="{{ $key }}">
                        <label for="{{ $key }}_template">HTML und CSS</label>
                    <textarea class="inp template-source" id="{{ $key }}_template" name="{{ $key }}_template" rows="28" spellcheck="false" data-default="{{ $renderer->defaultSource($key) }}">{{ old($key . '_template', $settings[$key . '_template'] ?? $renderer->source($tenant, $key)) }}</textarea>
                    </div>
                    <div><label>Live-Vorschau</label><iframe sandbox class="template-live-preview" data-editor="{{ $key }}" title="Vorschau {{ $label }}"></iframe></div>
                </div>
                <div class="field"><label for="{{ $noteKey }}">{{ str_ends_with($key, '_email') ? 'Einleitungstext für {note}' : 'Optionaler Platzhaltertext {note}' }}</label><textarea class="inp" id="{{ $noteKey }}" name="{{ $noteKey }}" rows="2">{{ old($noteKey, $settings[$noteKey] ?? '') }}</textarea></div>
            </section>
            @endforeach
            <div style="display:flex;justify-content:flex-end;gap:var(--space-3);margin-top:var(--space-6)"><button type="button" class="btn btn-secondary" id="template-cancel">Abbrechen</button><button type="submit" class="btn btn-primary"><i data-lucide="save" width="16" height="16"></i> Speichern</button></div>
        </div>
    </div>
</form>
<script>
const modal = document.getElementById('template-modal');
let previewLogo = @json($logoPreview);
const previewData = @json($previewData);
const previewCompany = @json($tenant->company ?: $tenant->name);
const previewCompanyAddress = @json(collect([$tenant->street, trim("{$tenant->zip} {$tenant->city}"), $tenant->country])->filter()->implode('<br>'));
const previewTenant = @json($previewTenant);
const previewLabels = @json($previewLabels);
document.querySelectorAll('.template-preview').forEach(button => button.addEventListener('click', () => {
    document.querySelectorAll('[data-template-editor]').forEach(editor => editor.hidden = editor.dataset.templateEditor !== button.dataset.template);
    modal.classList.add('open');
}));
document.getElementById('template-cancel').addEventListener('click', () => modal.classList.remove('open'));
function sourceForPreview(source, preview) {
    if (!source.includes('{{') && !source.includes('@')) return source;

    return source
        .replace(/@(?:p)(?:hp)[\s\S]*?@(?:endp)(?:hp)/g, '')
        .replace(/@(if|elseif|foreach)\([^\n]*\)/g, '')
        .replace(/@(endif|endforeach|else)/g, '')
        .replace(/\{!![\s\S]*?!!\}/g, 'Hinweise zum Dokument')
        .replace(/\{\{[\s\S]*?\}\}/g, expression => {
            if (expression.includes('font_size')) return '9';
            if (expression.includes('text_color')) return '#222';
            if (expression.includes('primary_color')) return '#01696f';
            if (expression.includes("__('billing.invoice_number')")) return previewLabels.invoiceNumber;
            if (expression.includes("__('billing.order_number')")) return previewLabels.orderNumber;
            if (expression.includes("__('billing.reference')")) return previewLabels.reference;
            if (expression.includes("__('billing.invoice_date')")) return previewLabels.invoiceDate;
            if (expression.includes("__('billing.due_date')")) return previewLabels.dueDate;
            if (expression.includes("__('billing.service_date')")) return previewLabels.serviceDate;
            if (expression.includes("__('billing.service_address')")) return previewLabels.serviceAddress;
            if (expression.includes("__('billing.description')")) return previewLabels.description;
            if (expression.includes("__('billing.quantity')")) return previewLabels.quantity;
            if (expression.includes("__('billing.unit_price')")) return previewLabels.unitPrice;
            if (expression.includes("__('billing.net_amount')")) return previewLabels.netAmount;
            if (expression.includes("__('billing.total_amount')")) return previewLabels.totalAmount;
            if (expression.includes("__('billing.gross_amount')")) return previewLabels.grossAmount;
            if (expression.includes("__('billing.payment_reference')")) return previewLabels.paymentReference;
            if (expression.includes("__('billing.bank_details')")) return previewLabels.bankDetails;
            if (expression.includes("__('billing.customer')")) return previewLabels.customer;
            if (expression.includes("__('billing.vat')")) return previewLabels.vat;
            if (expression.includes("__('billing.invoice')")) return previewLabels.invoice;
            if (expression.includes("__('billing.order')")) return previewLabels.order;
            if (expression.includes('faelligkeitsdatum')) return preview.dueDate;
            if (expression.includes('leistungsdatum')) return preview.serviceDate;
            if (expression.includes('paymentReference')) return preview.paymentReference;
            if (expression.includes('rechnungsnummer') || expression.includes('auftragsnummer')) return preview.number;
            if (expression.includes('datum') || expression.includes('date')) return preview.date;
            if (expression.includes('$pos->notizen')) return preview.itemNote;
            if (expression.includes('template_settings') || expression.includes('notizen')) return preview.note;
            if (expression.includes('bank_name')) return expression.includes('tenant->') ? previewTenant.bankName : preview.bankName;
            if (expression.includes('->iban')) return expression.includes('tenant->') ? previewTenant.iban : preview.iban;
            if (expression.includes('->bic')) return preview.bic;
            if (expression.includes("$steuer['satz']")) return preview.taxRate;
            if (expression.includes("$steuer['steuer']")) return preview.taxTotal;
            if (expression.includes('nettobetrag')) return preview.netTotal;
            if (expression.includes('bruttobetrag')) return preview.grossTotal;
            if (expression.includes('steuersatz')) return preview.itemTaxRate;
            if (expression.includes('rabatt')) return preview.itemDiscount;
            if (expression.includes('->position')) return preview.itemPosition;
            if (expression.includes('beschreibung')) return preview.itemDescription;
            if (expression.includes('menge')) return preview.itemQuantity;
            if (expression.includes('einheit')) return preview.itemUnit;
            if (expression.includes('einzelpreis')) return preview.itemUnitPrice;
            if (expression.includes('kunde_name') && expression.includes('kunde_firma')) return preview.recipientName || preview.recipientCompany;
            if (expression.includes('kunde_firma')) return preview.recipientCompany;
            if (expression.includes('kunde_name')) return preview.recipientName;
            if (expression.includes('kunde_strasse')) return preview.recipientStreet;
            if (expression.includes('kunde_plz')) return preview.recipientZip;
            if (expression.includes('kunde_ort')) return preview.recipientCity;
            if (expression.includes('kunde')) return preview.recipient.replaceAll('<br>', ' ');
            if (expression.includes('tenant->company') || expression.includes('tenant->name')) return previewTenant.company;
            if (expression.includes('tenant->street')) return previewTenant.street;
            if (expression.includes('tenant->zip')) return previewTenant.zip;
            if (expression.includes('tenant->city')) return previewTenant.city;
            if (expression.includes('tenant->country')) return previewTenant.country;
            if (expression.includes('tenant->webseiten') || expression.includes('tenant->webseite') || expression.includes('tenant->website')) return previewTenant.website;
            if (expression.includes('tenant->email')) return previewTenant.email;
            if (expression.includes('tenant->telefon')) return previewTenant.phone;
            if (expression.includes('tenant->ust_id') || expression.includes('tenant->vat_id')) return previewTenant.vatId;
            if (expression.includes('tenant->steuernummer')) return previewTenant.taxNumber;
            if (expression.includes('tenant->hrb')) return previewTenant.hrb;
            if (expression.includes('tenant->bank_name')) return previewTenant.bankName;
            if (expression.includes('tenant->iban')) return previewTenant.iban;
            return '';
        });
}
function updatePreview(editor) {
    const source = document.querySelector(`[data-editor="${editor}"].template-code .template-source`);
    const preview = document.querySelector(`[data-editor="${editor}"].template-live-preview`);
    if (!source || !preview) return;
    const isOrder = editor.includes('order');
    const data = previewData[isOrder ? 'order' : 'invoice'] ?? {
        number: isOrder ? 'AU-2026-0001' : 'RE-2026-0001', date: '21.09.2026', dueDate: '', serviceDate: '', paymentReference: '', qrCode: '', recipient: 'Max Mustermann<br>Beispielweg 2<br>12345 Berlin', items: '<table><tr><th>Beschreibung</th><th>Menge</th><th>Betrag</th></tr><tr><td>Beispielposition</td><td>1,00 Stk.</td><td>100,00 EUR</td></tr></table>', netTotal: '100,00 EUR', grossTotal: '119,00 EUR', taxTotal: '19,00 EUR', taxRate: '19%', note: '', bankName: '', iban: '', bic: '', recipientCompany: '', recipientName: 'Max Mustermann', recipientStreet: 'Beispielweg 2', recipientZip: '12345', recipientCity: 'Berlin', itemPosition: '1', itemDescription: 'Beispielposition', itemQuantity: '1,00 Stk.', itemUnit: 'Stk.', itemUnitPrice: '100,00 EUR', itemTaxRate: '19%', itemDiscount: '0%', itemNote: ''
    };
    let html = sourceForPreview(source.value, data)
        .replaceAll('{company}', previewCompany).replaceAll('{company_address}', previewCompanyAddress)
        .replaceAll('{document_title}', isOrder ? 'Auftrag' : 'Rechnung').replaceAll('{document_number}', data.number)
        .replaceAll('{document_date}', data.date).replaceAll('{recipient}', data.recipient).replaceAll('{greeting}', 'Sehr geehrte/r Max Mustermann,')
        .replaceAll('{items}', data.items).replaceAll('{net_total}', data.netTotal).replaceAll('{gross_total}', data.grossTotal).replaceAll('{note}', data.note).replaceAll('{email_footer}', previewCompany).replaceAll('{logo}', previewLogo ? `<img src="${previewLogo}" alt="Logo">` : '');
    html = html.replace(/<img[^>]*alt="Logo"[^>]*>/g, previewLogo ? `<img src="${previewLogo}" alt="Logo">` : '');
    html = html.replace(/<img[^>]*alt="QR-Code Zahlungsreferenz"[^>]*>/g, data.qrCode ? `<img src="${data.qrCode}" alt="QR-Code Zahlungsreferenz">` : '');
    if (editor === 'invoice_pdf') html = html.replace('</head>', '<style>body{border:none}.payment-qr{display:block}.payment-details{width:auto}.payment-qr-image{margin-top:5mm}</style></head>');
    preview.srcdoc = html;
}
document.querySelectorAll('.template-source').forEach(source => {
    updatePreview(source.closest('.template-code').dataset.editor);
    source.addEventListener('input', () => updatePreview(source.closest('.template-code').dataset.editor));
});
document.querySelectorAll('.template-reset').forEach(button => button.addEventListener('click', () => {
    const source = document.getElementById(button.dataset.editor + '_template');
    source.value = source.dataset.default;
    updatePreview(button.dataset.editor);
}));
document.getElementById('template-logo').addEventListener('change', event => {
    const [file] = event.target.files;
    if (!file) return;

    const reader = new FileReader();
    reader.addEventListener('load', () => {
        previewLogo = reader.result;
        const logoImage = document.getElementById('template-logo-preview');
        logoImage.src = previewLogo;
        logoImage.style.display = 'block';
        document.getElementById('template-logo-placeholder').style.display = 'none';
        document.querySelectorAll('.template-code').forEach(code => updatePreview(code.dataset.editor));
    });
    reader.readAsDataURL(file);
});
</script>
@endsection
