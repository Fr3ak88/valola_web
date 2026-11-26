@extends('layouts.app')

@section('title', 'Neues Angebot')

@section('content')
<div class="page-header">
    <div class="page-title">Neues Angebot</div>
    <a href="{{ route('angebote.index') }}" class="btn btn-secondary"><i data-lucide="arrow-left" width="16" height="16"></i> Zurück</a>
</div>

<form method="POST" action="{{ route('angebote.store') }}" id="angebotForm">
    @csrf
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <div class="card">
                <div class="card-header"><div class="card-title"><i data-lucide="user" width="16" height="16"></i> Empfänger</div></div>
                <div class="card-body">
                    <div class="field" style="margin-bottom:var(--space-5);position:relative" id="customerSearchWrap">
                        <label class="form-label">Kunde suchen</label>
                        <div style="position:relative">
                            <input type="text" id="customerSearch" class="form-input" placeholder="Name, Firma oder E-Mail eingeben..." autocomplete="off" style="padding-left:var(--space-10)">
                            <i data-lucide="search" width="16" style="position:absolute;left:var(--space-3);top:50%;transform:translateY(-50%);color:var(--color-text-faint);pointer-events:none"></i>
                            <button type="button" id="customerClear" style="display:none;position:absolute;right:var(--space-3);top:50%;transform:translateY(-50%);color:var(--color-text-faint);padding:var(--space-1)" title="Auswahl aufheben"><i data-lucide="x" width="14" height="14"></i></button>
                        </div>
                        <input type="hidden" name="customer_id" id="customerId" value="{{ old('customer_id') }}">
                        <div id="customerDropdown" style="display:none;position:absolute;top:100%;left:0;right:0;z-index:50;margin-top:var(--space-1);background:var(--color-surface-2);border:1.5px solid var(--color-border);border-radius:var(--radius-lg);box-shadow:var(--shadow-lg);max-height:260px;overflow-y:auto"></div>
                    </div>
                    <div class="form-section"><div class="form-section-title">Adressdaten</div></div>
                    <div class="space-y-4">
                        <div class="form-grid">
                            <div class="field"><label class="form-label">Name</label><input type="text" name="kunde_name" class="form-input" value="{{ old('kunde_name') }}" placeholder="Vor- und Nachname"></div>
                            <div class="field"><label class="form-label">Firma</label><input type="text" name="kunde_firma" class="form-input" value="{{ old('kunde_firma') }}" placeholder="Firmenname"></div>
                        </div>
                        <div class="field"><label class="form-label">E-Mail <span style="color:var(--color-error)">*</span></label><input type="email" name="kunde_email" class="form-input" value="{{ old('kunde_email') }}" placeholder="kunde@beispiel.de" required></div>
                        <div class="field"><label class="form-label">Straße, Hausnummer</label><input type="text" name="kunde_strasse" class="form-input" value="{{ old('kunde_strasse') }}" placeholder="Musterstraße 1"></div>
                        <div class="form-grid-3">
                            <div class="field"><label class="form-label">PLZ</label><input type="text" name="kunde_plz" class="form-input" value="{{ old('kunde_plz') }}" placeholder="12345"></div>
                            <div class="field"><label class="form-label">Ort</label><input type="text" name="kunde_ort" class="form-input" value="{{ old('kunde_ort') }}" placeholder="Musterstadt"></div>
                            <div class="field"><label class="form-label">Land</label><input type="text" name="kunde_land" class="form-input" value="{{ old('kunde_land', 'DE') }}" maxlength="2"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header" style="display:flex;align-items:center;justify-content:space-between">
                    <div class="card-title" style="margin-bottom:0"><i data-lucide="list" width="16" height="16"></i> Positionen</div>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="addRow()"><i data-lucide="plus" width="14" height="14"></i> Hinzufügen</button>
                </div>
                <div class="card-body table-scroll" style="padding:0;overflow-x:auto">
                    <table class="article-table" id="positionsTable">
                        <thead><tr><th style="width:50px">#</th><th>Beschreibung</th><th style="width:70px">Menge</th><th style="width:60px">Einheit</th><th style="width:90px">Einzelpreis</th>@if(!$tenant->kleinunternehmer)<th style="width:70px">MwSt %</th>@endif<th style="width:70px">Rabatt %</th><th style="width:110px">Netto</th><th style="width:100px"></th></tr></thead>
                        <tbody id="positionsBody">
                            <tr class="position-row">
                                <td style="font-family:var(--font-mono);color:var(--color-text-faint)">1</td>
                                <td style="position:relative"><input type="text" name="positions[0][beschreibung]" class="form-input" placeholder="Artikel / Leistung" required autocomplete="off" oninput="searchProduct(this)" onfocus="searchProduct(this)"><div class="product-dropdown" style="display:none"></div></td>
                                <td><input type="number" name="positions[0][menge]" class="form-input" value="1" min="0.01" step="0.01" required onchange="calcRow(this)"></td>
                                <td><input type="text" name="positions[0][einheit]" class="form-input" value="Stk"></td>
                                <td><input type="number" name="positions[0][einzelpreis]" class="form-input" value="0.00" min="0" step="0.01" required onchange="calcRow(this)"></td>
                                @if($tenant->kleinunternehmer)<input type="hidden" name="positions[0][steuersatz]" value="0">@else<td><input type="number" name="positions[0][steuersatz]" class="form-input" value="19" min="0" max="100" step="0.01" required onchange="calcRow(this)"></td>@endif
                                <td><input type="number" name="positions[0][rabatt]" class="form-input" value="0" min="0" max="100" step="0.01" onchange="calcRow(this)"></td>
                                <td><span class="row-netto" style="font-family:var(--font-mono);font-weight:500;color:var(--color-text-muted)">0,00 €</span></td>
                                <td style="display:flex;gap:var(--space-1)"><button type="button" class="btn btn-secondary btn-sm" onclick="toggleNote(this)" title="Notiz"><i data-lucide="file-text" width="14" height="14"></i></button><button type="button" class="btn btn-secondary btn-sm" onclick="removeRow(this)" title="Entfernen" style="color:var(--color-error)"><i data-lucide="trash-2" width="14" height="14"></i></button></td>
                            </tr>
                            <tr class="note-row" style="display:none"><td colspan="9" style="padding:0 var(--space-2) var(--space-2)"><textarea name="positions[0][notizen]" class="form-input" rows="2" placeholder="Optionale Notiz zur Position..." style="font-size:var(--text-sm)"></textarea></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="lg:col-span-1">
            <div class="card">
                <div class="card-header"><div class="card-title"><i data-lucide="settings" width="16" height="16"></i> Angebotsdaten</div></div>
                <div class="card-body"><div class="field"><label class="form-label">Gültig bis <span style="color:var(--color-error)">*</span></label><input type="date" name="gueltig_bis" class="form-input" value="{{ old('gueltig_bis', now()->addDays(14)->format('Y-m-d')) }}" required></div></div>
            </div>
            <div class="card" style="background:var(--color-surface-offset)">
                <div class="card-header"><div class="card-title"><i data-lucide="calculator" width="16" height="16"></i> Beträge</div></div>
                <div class="card-body">
                    <div style="display:flex;justify-content:space-between;margin-bottom:var(--space-2);font-size:var(--text-sm)"><span style="color:var(--color-text-muted)">Netto</span><span id="sumNetto" style="font-family:var(--font-mono);font-weight:500">0,00 €</span></div>
                    @if($tenant->kleinunternehmer)<div class="field-hint" style="margin-bottom:var(--space-2)">Gemäß § 19 UStG wird keine Umsatzsteuer berechnet.</div>@else<div id="mwstDetails" style="margin-bottom:var(--space-2);font-size:var(--text-sm)"></div>@endif
                    <div style="display:flex;justify-content:space-between;font-size:var(--text-sm);padding-top:var(--space-2);border-top:1px solid var(--color-divider)"><span style="font-weight:600">Gesamtbetrag</span><span id="sumBrutto" style="font-family:var(--font-mono);font-weight:600">0,00 €</span></div>
                </div>
            </div>
            <div class="card"><div class="card-header"><div class="card-title">Notizen</div></div><div class="card-body"><textarea name="notizen" class="form-input" rows="3" placeholder="Optionale Notizen...">{{ old('notizen') }}</textarea></div></div>
            <button type="submit" class="btn btn-primary" style="width:100%"><i data-lucide="check" width="16" height="16"></i> Angebot erstellen</button>
        </div>
    </div>
</form>
@endsection

@section('scripts')
<script>
let rowIndex = 1;
const customers = @json($customers);
const vatCell = @json(!$tenant->kleinunternehmer ? '<td><input type="number" name="positions[INDEX][steuersatz]" class="form-input" value="19" min="0" max="100" step="0.01" required onchange="calcRow(this)"></td>' : '<input type="hidden" name="positions[INDEX][steuersatz]" value="0">');

function addRow() {
    const body = document.getElementById('positionsBody');
    const row = document.createElement('tr');
    row.className = 'position-row';
    row.innerHTML = `<td style="font-family:var(--font-mono);color:var(--color-text-faint)">${rowIndex + 1}</td><td style="position:relative"><input type="text" name="positions[${rowIndex}][beschreibung]" class="form-input" placeholder="Artikel / Leistung" required autocomplete="off" oninput="searchProduct(this)" onfocus="searchProduct(this)"><div class="product-dropdown" style="display:none"></div></td><td><input type="number" name="positions[${rowIndex}][menge]" class="form-input" value="1" min="0.01" step="0.01" required onchange="calcRow(this)"></td><td><input type="text" name="positions[${rowIndex}][einheit]" class="form-input" value="Stk"></td><td><input type="number" name="positions[${rowIndex}][einzelpreis]" class="form-input" value="0.00" min="0" step="0.01" required onchange="calcRow(this)"></td>${vatCell.replaceAll('INDEX', rowIndex)}<td><input type="number" name="positions[${rowIndex}][rabatt]" class="form-input" value="0" min="0" max="100" step="0.01" onchange="calcRow(this)"></td><td><span class="row-netto" style="font-family:var(--font-mono);font-weight:500;color:var(--color-text-muted)">0,00 €</span></td><td style="display:flex;gap:var(--space-1)"><button type="button" class="btn btn-secondary btn-sm" onclick="toggleNote(this)" title="Notiz"><i data-lucide="file-text" width="14" height="14"></i></button><button type="button" class="btn btn-secondary btn-sm" onclick="removeRow(this)" title="Entfernen" style="color:var(--color-error)"><i data-lucide="trash-2" width="14" height="14"></i></button></td>`;
    const note = document.createElement('tr');
    note.className = 'note-row'; note.style.display = 'none';
    note.innerHTML = `<td colspan="9" style="padding:0 var(--space-2) var(--space-2)"><textarea name="positions[${rowIndex}][notizen]" class="form-input" rows="2" placeholder="Optionale Notiz zur Position..." style="font-size:var(--text-sm)"></textarea></td>`;
    body.append(row, note); rowIndex++; lucide.createIcons(); recalcAll();
}
function toggleNote(button) { const row = button.closest('tr').nextElementSibling; if (row?.classList.contains('note-row')) row.style.display = row.style.display === 'none' ? '' : 'none'; }
function removeRow(button) { const row = button.closest('tr'); const note = row.nextElementSibling; if (document.querySelectorAll('.position-row').length > 1) { row.remove(); note?.remove(); recalcAll(); } }
function calcRow(input) { const row = input.closest('tr'); const quantity = parseFloat(row.querySelector('[name*="[menge]"]').value) || 0; const price = parseFloat(row.querySelector('[name*="[einzelpreis]"]').value) || 0; const discount = parseFloat(row.querySelector('[name*="[rabatt]"]').value) || 0; row.querySelector('.row-netto').textContent = (quantity * price * (1 - discount / 100)).toLocaleString('de-DE', {minimumFractionDigits: 2}) + ' €'; recalcAll(); }
function recalcAll() {
    let net = 0; const taxByRate = {};
    document.querySelectorAll('.position-row').forEach(row => { const quantity = parseFloat(row.querySelector('[name*="[menge]"]')?.value) || 0; const price = parseFloat(row.querySelector('[name*="[einzelpreis]"]')?.value) || 0; const discount = parseFloat(row.querySelector('[name*="[rabatt]"]')?.value) || 0; const rate = parseFloat(row.querySelector('[name*="[steuersatz]"]')?.value) || 0; const amount = quantity * price * (1 - discount / 100); net += amount; if (rate > 0) taxByRate[rate] = (taxByRate[rate] || 0) + amount * rate / 100; });
    const tax = Object.values(taxByRate).reduce((sum, value) => sum + value, 0);
    document.getElementById('sumNetto').textContent = net.toLocaleString('de-DE', {minimumFractionDigits: 2}) + ' €';
    document.getElementById('sumBrutto').textContent = (net + tax).toLocaleString('de-DE', {minimumFractionDigits: 2}) + ' €';
    const details = document.getElementById('mwstDetails');
    if (details) details.innerHTML = Object.entries(taxByRate).map(([rate, value]) => `<div style="display:flex;justify-content:space-between"><span style="color:var(--color-text-muted)">MwSt (${rate}%)</span><span style="font-family:var(--font-mono)">${value.toLocaleString('de-DE', {minimumFractionDigits: 2})} €</span></div>`).join('');
}
function searchProduct(input) {
    const dropdown = input.closest('td').querySelector('.product-dropdown'); const query = input.value.trim();
    if (query.length < 2) { dropdown.style.display = 'none'; return; }
    fetch(`{{ route('api.produkte.search') }}?q=${encodeURIComponent(query)}`, {headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}}).then(response => response.json()).then(products => { dropdown.innerHTML = products.map(product => `<div class="product-result" style="padding:var(--space-2) var(--space-3);cursor:pointer;border-bottom:1px solid var(--color-divider);font-size:var(--text-sm)" data-product='${JSON.stringify(product).replace(/'/g, '&#39;')}'><div style="font-weight:500">${product.artikelnummer} - ${product.name}</div><div style="color:var(--color-text-muted);font-size:var(--text-xs)">${parseFloat(product.einzelpreis).toLocaleString('de-DE', {minimumFractionDigits:2})} € / ${product.einheit}</div></div>`).join(''); dropdown.style.display = products.length ? 'block' : 'none'; }).catch(() => dropdown.style.display = 'none');
}
document.addEventListener('click', event => { const product = event.target.closest('.product-result'); if (product) { const data = JSON.parse(product.dataset.product); const row = product.closest('td'); row.querySelector('[name*="[beschreibung]"]').value = data.name; const position = row.closest('tr'); position.querySelector('[name*="[einzelpreis]"]').value = data.einzelpreis; position.querySelector('[name*="[einheit]"]').value = data.einheit; const tax = position.querySelector('[name*="[steuersatz]"]'); if (tax) tax.value = data.steuersatz; row.querySelector('.product-dropdown').style.display = 'none'; calcRow(position.querySelector('[name*="[menge]"]')); return; } if (!event.target.closest('.product-dropdown')) document.querySelectorAll('.product-dropdown').forEach(dropdown => dropdown.style.display = 'none'); });
function selectCustomer(customer) { document.getElementById('customerSearch').value = customer.company || customer.name || ''; document.getElementById('customerId').value = customer.id; document.getElementById('customerClear').style.display = 'flex'; document.getElementById('customerDropdown').style.display = 'none'; [['kunde_name', customer.name], ['kunde_firma', customer.company], ['kunde_email', customer.email], ['kunde_strasse', customer.street], ['kunde_plz', customer.zip], ['kunde_ort', customer.city], ['kunde_land', customer.country]].forEach(([name, value]) => { document.querySelector(`[name="${name}"]`).value = value || ''; }); }
const customerSearch = document.getElementById('customerSearch'); const customerDropdown = document.getElementById('customerDropdown');
customerSearch.addEventListener('input', () => { const query = customerSearch.value.toLowerCase().trim(); document.getElementById('customerId').value = ''; document.getElementById('customerClear').style.display = 'none'; const matches = customers.filter(customer => [customer.name, customer.company, customer.email].some(value => value?.toLowerCase().includes(query))).slice(0, 10); customerDropdown.innerHTML = matches.map((customer, index) => `<div class="customer-result" data-index="${index}" style="padding:var(--space-3) var(--space-4);cursor:pointer;border-bottom:1px solid var(--color-divider)"><div style="font-size:var(--text-sm);font-weight:500">${customer.company || customer.name || customer.email}</div><div style="font-size:var(--text-xs);color:var(--color-text-muted)">${[customer.email, [customer.zip, customer.city].filter(Boolean).join(' ')].filter(Boolean).join(' - ')}</div></div>`).join(''); customerDropdown.style.display = query && matches.length ? 'block' : 'none'; customerDropdown._matches = matches; });
customerDropdown.addEventListener('click', event => { const result = event.target.closest('.customer-result'); if (result) selectCustomer(customerDropdown._matches[Number(result.dataset.index)]); });
document.getElementById('customerClear').addEventListener('click', () => { customerSearch.value = ''; document.getElementById('customerId').value = ''; document.getElementById('customerClear').style.display = 'none'; ['kunde_name','kunde_firma','kunde_email','kunde_strasse','kunde_plz','kunde_ort','kunde_land'].forEach(name => document.querySelector(`[name="${name}"]`).value = ''); });
document.addEventListener('click', event => { if (!document.getElementById('customerSearchWrap').contains(event.target)) customerDropdown.style.display = 'none'; });
recalcAll();
</script>
@endsection
