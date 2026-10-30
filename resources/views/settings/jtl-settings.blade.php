@extends('layouts.app')

@section('title', 'JTL-Wawi Einstellungen')

@section('content')
@include('settings._navigation', ['activeSettingsTab' => 'jtl'])

@if(!$isAdmin)
    <div class="alert alert-info" style="margin-bottom:var(--space-4)">
        <i data-lucide="info" width="16" height="16"></i>
        <div><div class="alert-text">Nur Firmenadmins können diese Einstellungen ändern.</div></div>
    </div>
@endif

@if($jtlConfigured)
    <div style="display:flex;gap:var(--space-3);margin-bottom:var(--space-4)">
        <span class="status-badge status-ok" style="padding:var(--space-2) var(--space-4);font-size:var(--text-sm)">
            <i data-lucide="check-circle" width="14" height="14"></i>
            Verbunden via {{ $jtlMode === 'cloud' ? 'Cloud API' : 'API-Key' }}
        </span>
        @if($jtlAuthenticated)
            <span class="status-badge status-ok" style="padding:var(--space-2) var(--space-4);font-size:var(--text-sm)">
                Token gültig
            </span>
        @else
            <span class="status-badge status-error" style="padding:var(--space-2) var(--space-4);font-size:var(--text-sm)">
                Token abgelaufen
            </span>
        @endif
    </div>
@endif

<style>
    .tabs { display:flex; gap:0; border-bottom:2px solid var(--color-border); margin-bottom:var(--space-6); }
    .tab-btn { padding:var(--space-3) var(--space-5); background:none; border:none; border-bottom:2px solid transparent; margin-bottom:-2px; cursor:pointer; font-size:var(--text-sm); font-weight:500; color:var(--color-text-muted); display:flex; align-items:center; gap:var(--space-2); transition:all .15s; }
    .tab-btn:hover { color:var(--color-text); }
    .tab-btn.active { color:var(--color-primary); border-bottom-color:var(--color-primary); }
    .tab-panel { display:none; }
    .tab-panel.active { display:block; }
    .tab-status { width:8px; height:8px; border-radius:50%; display:inline-block; }
    .tab-status.ok { background:var(--color-success, #22c55e); }
    .tab-status.off { background:var(--color-text-faint); }
</style>

<div class="tabs" role="tablist">
    <button class="tab-btn active" onclick="switchTab('db')" id="tab-btn-db" role="tab">
        <i data-lucide="database" width="14" height="14"></i>
        Datenbank (OnPremise)
        @if(!empty($tenant->jtl_host))
            <span class="tab-status ok"></span>
        @endif
    </button>
    <button class="tab-btn" onclick="switchTab('apikey')" id="tab-btn-apikey" role="tab">
        <i data-lucide="key" width="14" height="14"></i>
        API-Key (OnPremise)
        @if($jtlConfigured)
            <span class="tab-status ok"></span>
        @endif
    </button>
    <button class="tab-btn" onclick="switchTab('cloud')" id="tab-btn-cloud" role="tab">
        <i data-lucide="cloud" width="14" height="14"></i>
        Cloud API
        @if(!empty($tenant->jtl_cloud_client_id))
            <span class="tab-status ok"></span>
        @endif
    </button>
</div>

{{-- ═══ TAB 1: Datenbank ═══ --}}
<div class="tab-panel active" id="panel-db" role="tabpanel">
    <div class="card">
        <div class="card-title"><i data-lucide="database" width="16" height="16"></i> SQL Server Datenbankverbindung</div>
        <p style="font-size:var(--text-sm);color:var(--color-text-muted);margin-bottom:var(--space-4)">
            Verbinde dich direkt mit der JTL-Wawi SQL Server Datenbank auf deinem lokalen Rechner oder Netzwerk.
        </p>
        <form method="POST" action="{{ route('jtl.settings.db.save') }}" id="formDb">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field">
                    <label>Host <span class="req">*</span></label>
                    <input type="text" name="jtl_host" class="inp" placeholder="z.B. 192.168.1.100" value="{{ old('jtl_host', $tenant->jtl_host) }}" {{ $isAdmin ? 'required' : 'disabled' }}>
                </div>
                <div class="field">
                    <label>Port <span class="req">*</span></label>
                    <input type="text" name="jtl_port" class="inp" placeholder="z.B. 1433" value="{{ old('jtl_port', $tenant->jtl_port) }}" {{ $isAdmin ? 'required' : 'disabled' }}>
                </div>
                <div class="field">
                    <label>Datenbank <span class="req">*</span></label>
                    <input type="text" name="jtl_database" class="inp" placeholder="z.B. jtl_wawi" value="{{ old('jtl_database', $tenant->jtl_database) }}" {{ $isAdmin ? 'required' : 'disabled' }}>
                </div>
                <div class="field">
                    <label>Benutzername <span class="req">*</span></label>
                    <input type="text" name="jtl_username" class="inp" placeholder="z.B. sa" value="{{ old('jtl_username', $tenant->jtl_username) }}" {{ $isAdmin ? 'required' : 'disabled' }}>
                </div>
                <div class="field form-full">
                    <label>Passwort</label>
                    <input type="password" name="jtl_password" class="inp" placeholder="{{ $tenant->jtl_password ? '•••••••• (gesetzt — leer lassen zum Beibehalten)' : 'Passwort eingeben' }}" {{ $isAdmin ? '' : 'disabled' }}>
                    <div class="field-hint">Leer lassen, um das bestehende Passwort beizubehalten.</div>
                </div>
            </div>
            <div style="display:flex;gap:var(--space-3);margin-top:var(--space-4)">
                @if($isAdmin)
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="save" width="16" height="16"></i> Speichern
                </button>
                <button type="button" class="btn btn-secondary" onclick="testDb()">
                    <i data-lucide="activity" width="16" height="16"></i> Testen
                </button>
                @endif
            </div>
        </form>
        <div id="resultDb" style="margin-top:var(--space-4)"></div>
    </div>
</div>

{{-- ═══ TAB 2: API-Key ═══ --}}
<div class="tab-panel" id="panel-apikey" role="tabpanel">
    <div class="card">
        <div class="card-title"><i data-lucide="key" width="16" height="16"></i> JTL-Wawi API-Key (OnPremise)</div>

        <div style="background:var(--color-surface-2);border-radius:8px;padding:var(--space-4);margin-bottom:var(--space-4)">
            <div style="font-weight:600;margin-bottom:var(--space-2);display:flex;align-items:center;gap:var(--space-2)">
                <i data-lucide="info" width="16" height="16" style="color:var(--color-primary)"></i>
                So geht's (2-Schritt):
            </div>
            <ol style="font-size:var(--text-sm);color:var(--color-text-muted);margin:0;padding-left:var(--space-5);list-style:decimal;display:flex;flex-direction:column;gap:var(--space-1)">
                <li>Öffne JTL-Wawi → <b>Admin → App Registration</b> und klicke auf <b>App registrieren</b>.</li>
                <li>Gib hier deine Wawi-Host-URL ein und klicke <b>Registrieren</b> — unsere App sendet die Anfrage.</li>
                <li>In der Wawi wird ein Dialog angezeigt — <b>bestätige die Registrierung</b>.</li>
                <li>Klicke danach auf <b>API-Key abrufen</b> — der Key wird automatisch gespeichert.</li>
            </ol>
        </div>

        {{-- Schritt 1: Host + Registrieren --}}
        <div style="background:var(--color-surface-2);border-radius:8px;padding:var(--space-4);margin-bottom:var(--space-4)" id="step1-box">
            <div style="font-weight:600;margin-bottom:var(--space-3);display:flex;align-items:center;gap:var(--space-2)">
                <span style="background:var(--color-primary);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:var(--text-xs)" id="step1-num">1</span>
                Registrierungsanfrage senden
            </div>
            <form id="formRegister">
                <div class="field" style="margin-bottom:var(--space-3)">
                    <label>Wawi-Host-URL <span class="req">*</span></label>
                    <input type="url" name="jtl_api_host" class="inp" placeholder="https://185.214.191.42:5883"
                        value="{{ old('jtl_api_host', $tenant->jtl_api_host) }}" {{ $isAdmin ? '' : 'disabled' }}>
                </div>
                <div class="field" style="margin-bottom:var(--space-3)">
                    <label>API-Mandant <span class="req">*</span></label>
                    <input type="text" name="jtl_api_tenant" class="inp" placeholder="z.B. eazybusiness oder Mandant_1"
                        value="{{ old('jtl_api_tenant', $tenant->jtl_api_tenant ?: 'eazybusiness') }}" {{ $isAdmin ? '' : 'disabled' }}>
                    <div class="field-hint">Wird als Pfadsegment verwendet: <code>/api/&lt;Mandant&gt;/authentication</code>. Die Verbindung erfolgt per HTTPS.</div>
                </div>
                @if($isAdmin)
                <button type="button" class="btn btn-primary" onclick="registerApp()" id="btnRegister">
                    <i data-lucide="send" width="16" height="16"></i> Registrieren
                </button>
                @endif
            </form>
            <div id="resultRegister" style="margin-top:var(--space-3)"></div>
        </div>

        {{-- Schritt 2: API-Key abrufen --}}
        <div style="background:var(--color-surface-2);border-radius:8px;padding:var(--space-4);margin-bottom:var(--space-4)" id="step2-box">
            <div style="font-weight:600;margin-bottom:var(--space-3);display:flex;align-items:center;gap:var(--space-2)">
                <span style="background:var(--color-text-muted);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:var(--text-xs)" id="step2-num">2</span>
                API-Key abrufen <span style="font-weight:400;color:var(--color-text-muted);font-size:var(--text-xs)">(nach Bestätigung in der Wawi)</span>
            </div>
            <form id="formConfirm">
                <input type="hidden" name="jtl_api_host" id="confirmHost" value="{{ $tenant->jtl_api_host }}">
                <input type="hidden" name="jtl_api_tenant" id="confirmTenant" value="{{ $tenant->jtl_api_tenant ?: 'eazybusiness' }}">
                <input type="hidden" name="registration_id" id="confirmRegId" value="">
                @if($isAdmin)
                <button type="button" class="btn btn-primary" onclick="confirmApiKey()" id="btnConfirm" disabled>
                    <i data-lucide="download" width="16" height="16"></i> API-Key abrufen
                </button>
                @endif
            </form>
            <div id="resultConfirm" style="margin-top:var(--space-3)"></div>
        </div>

        {{-- Manuell (Fallback) --}}
        <div style="background:var(--color-surface-2);border-radius:8px;padding:var(--space-4)">
            <div style="font-weight:600;margin-bottom:var(--space-3);display:flex;align-items:center;gap:var(--space-2)">
                <span style="background:var(--color-text-muted);color:#fff;border-radius:50%;width:24px;height:24px;display:flex;align-items:center;justify-content:center;font-size:var(--text-xs)">Manuell</span>
                API-Key manuell eingeben
            </div>
            <form method="POST" action="{{ route('jtl.settings.apikey.save') }}" id="formApiKey">
                @csrf
                @method('PUT')
                <div class="form-grid">
                    <div class="field form-full">
                        <label>Wawi-Host-URL</label>
                        <input type="url" name="jtl_api_host" class="inp" placeholder="https://185.214.191.42:5883"
                            value="{{ old('jtl_api_host', $tenant->jtl_api_host) }}" {{ $isAdmin ? '' : 'disabled' }}>
                    </div>
                    <div class="field form-full">
                        <label>API-Mandant</label>
                        <input type="text" name="jtl_api_tenant" class="inp" placeholder="eazybusiness oder Mandant_1"
                            value="{{ old('jtl_api_tenant', $tenant->jtl_api_tenant ?: 'eazybusiness') }}" {{ $isAdmin ? '' : 'disabled' }}>
                    </div>
                    <div class="field form-full">
                        <label>API-Key</label>
                        <input type="text" name="jtl_api_key" class="inp" placeholder="UUID aus JTL-Wawi"
                            value="{{ old('jtl_api_key', $tenant->jtl_api_key) }}" {{ $isAdmin ? '' : 'disabled' }}>
                    </div>
                    <div class="field form-full">
                        <label>Tenant-ID</label>
                        <input type="text" name="jtl_tenant_id" class="inp" placeholder="Optional"
                            value="{{ old('jtl_tenant_id', $tenant->jtl_tenant_id) }}" {{ $isAdmin ? '' : 'disabled' }}>
                    </div>
                </div>
                <div style="display:flex;gap:var(--space-3);margin-top:var(--space-4)">
                    @if($isAdmin)
                    <button type="submit" class="btn btn-primary">
                        <i data-lucide="save" width="16" height="16"></i> Speichern
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="testApiKey()">
                        <i data-lucide="activity" width="16" height="16"></i> Verbindung testen
                    </button>
                    @endif
                </div>
            </form>
            <div id="resultApiKey" style="margin-top:var(--space-3)"></div>
        </div>
    </div>
</div>

{{-- ═══ TAB 3: Cloud API ═══ --}}
<div class="tab-panel" id="panel-cloud" role="tabpanel">
    <div class="card">
        <div class="card-title"><i data-lucide="cloud" width="16" height="16"></i> JTL-Wawi Cloud API (OAuth2)</div>
        <p style="font-size:var(--text-sm);color:var(--color-text-muted);margin-bottom:var(--space-4)">
            Verbinde dich über die JTL Cloud API mit Client Credentials. Registriere deine App im <a href="https://partner.jtl-cloud.com" target="_blank" style="color:var(--color-primary)">JTL Partner Portal</a>.
        </p>
        <form method="POST" action="{{ route('jtl.settings.cloud.save') }}" id="formCloud">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field form-full">
                    <label>Client ID <span class="req">*</span></label>
                    <input type="text" name="jtl_client_id" class="inp" placeholder="z.B. client_xxxxx" value="{{ old('jtl_client_id', $tenant->jtl_cloud_client_id ? '•••••••• (gesetzt)' : '') }}" {{ $isAdmin ? 'required' : 'disabled' }}>
                    <div class="field-hint">Client ID aus dem JTL Partner Portal.</div>
                </div>
                <div class="field form-full">
                    <label>Client Secret <span class="req">*</span></label>
                    <input type="password" name="jtl_client_secret" class="inp" placeholder="Client Secret eingeben" value="{{ old('jtl_client_secret') }}" {{ $isAdmin ? 'required' : 'disabled' }}>
                    <div class="field-hint">Client Secret aus dem Partner Portal.</div>
                </div>
                <div class="field form-full">
                    <label>Tenant ID <span class="req">*</span></label>
                    <input type="text" name="jtl_cloud_tenant_id" class="inp" placeholder="z.B. tenant_xxxxx" value="{{ old('jtl_cloud_tenant_id', $tenant->jtl_cloud_tenant_id) }}" {{ $isAdmin ? 'required' : 'disabled' }}>
                    <div class="field-hint">Die JTL-Wawi Tenant ID für die spezifische Instanz.</div>
                </div>
            </div>
            <div style="display:flex;gap:var(--space-3);margin-top:var(--space-4)">
                @if($isAdmin)
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="save" width="16" height="16"></i> Speichern
                </button>
                <button type="button" class="btn btn-secondary" onclick="testCloud()">
                    <i data-lucide="activity" width="16" height="16"></i> Verbindung testen
                </button>
                @endif
            </div>
        </form>
        <div id="resultCloud" style="margin-top:var(--space-4)"></div>
    </div>
</div>

@endsection

@section('scripts')
<script>
function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.getElementById('tab-btn-' + tab).classList.add('active');
    document.getElementById('panel-' + tab).classList.add('active');
}

function showResult(elId, success, message) {
    const el = document.getElementById(elId);
    el.className = success ? 'alert alert-success' : 'alert alert-error';
    el.textContent = message;
}

async function testDb() {
    const btn = event.target;
    const form = document.getElementById('formDb');
    const data = new FormData(form);
    data.delete('_method');
    btn.disabled = true; btn.textContent = 'Teste…';
    try {
        const resp = await fetch('{{ route("jtl.settings.db.test") }}', {
            method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }, body: data
        });
        const json = await resp.json();
        showResult('resultDb', json.success, json.message);
    } catch (e) { showResult('resultDb', false, 'Fehler: ' + e.message); }
    btn.disabled = false; btn.textContent = 'Testen';
}

async function testApiKey() {
    const btn = event.target;
    const form = document.getElementById('formApiKey');
    const data = new FormData(form);
    data.delete('_method');
    btn.disabled = true; btn.textContent = 'Teste…';
    try {
        const resp = await fetch('{{ route("jtl.settings.apikey.test") }}', {
            method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }, body: data
        });
        const json = await resp.json();
        showResult('resultApiKey', json.success, json.message);
    } catch (e) { showResult('resultApiKey', false, 'Fehler: ' + e.message); }
    btn.disabled = false; btn.textContent = 'Verbindung testen';
}

async function registerApp() {
    const btn = document.getElementById('btnRegister');
    const hostInput = document.querySelector('#formRegister input[name="jtl_api_host"]');
    const tenantInput = document.querySelector('#formRegister input[name="jtl_api_tenant"]');
    const host = hostInput.value.trim();
    const apiTenant = tenantInput.value.trim();
    if (!host || !apiTenant) { showResult('resultRegister', false, 'Bitte Host-URL und API-Mandant eingeben.'); return; }

    btn.disabled = true; btn.textContent = 'Sende Anfrage…';
    try {
        const resp = await fetch('{{ route("jtl.settings.apikey.register") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
            body: new URLSearchParams({ jtl_api_host: host, jtl_api_tenant: apiTenant })
        });
        const json = await resp.json();
        if (json.success) {
            document.getElementById('confirmHost').value = host;
            document.getElementById('confirmTenant').value = apiTenant;
            document.getElementById('confirmRegId').value = json.registrationId;
            document.getElementById('btnConfirm').disabled = false;
            document.getElementById('step1-num').textContent = '\u2713';
            document.getElementById('step1-num').style.background = '#22c55e';
            document.getElementById('step2-num').style.background = 'var(--color-primary)';
            showResult('resultRegister', true, 'Anfrage gesendet! Bestätige jetzt in der Wawi (Admin \u2192 App Registration).');
        } else {
            showResult('resultRegister', false, json.message);
        }
    } catch (e) { showResult('resultRegister', false, 'Fehler: ' + e.message); }
    btn.disabled = false; btn.textContent = 'Registrieren';
}

async function confirmApiKey() {
    const btn = document.getElementById('btnConfirm');
    const host = document.getElementById('confirmHost').value;
    const apiTenant = document.getElementById('confirmTenant').value;
    const regId = document.getElementById('confirmRegId').value;
    if (!regId) { showResult('resultConfirm', false, 'Keine Registration-ID vorhanden. Zuerst registrieren.'); return; }

    btn.disabled = true; btn.textContent = 'Hole API-Key…';
    try {
        const resp = await fetch('{{ route("jtl.settings.apikey.confirm") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
            body: new URLSearchParams({ jtl_api_host: host, jtl_api_tenant: apiTenant, registration_id: regId })
        });
        const json = await resp.json();
        showResult('resultConfirm', json.success, json.message);
        if (json.success) {
            document.getElementById('step2-num').textContent = '\u2713';
            document.getElementById('step2-num').style.background = '#22c55e';
            setTimeout(() => location.reload(), 1500);
        }
    } catch (e) { showResult('resultConfirm', false, 'Fehler: ' + e.message); }
    btn.disabled = false; btn.textContent = 'API-Key abrufen';
}

async function testCloud() {
    const btn = event.target;
    const form = document.getElementById('formCloud');
    const data = new FormData(form);
    data.delete('_method');
    btn.disabled = true; btn.textContent = 'Teste…';
    try {
        const resp = await fetch('{{ route("jtl.settings.cloud.test") }}', {
            method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }, body: data
        });
        const json = await resp.json();
        showResult('resultCloud', json.success, json.message);
    } catch (e) { showResult('resultCloud', false, 'Fehler: ' + e.message); }
    btn.disabled = false; btn.textContent = 'Verbindung testen';
}
</script>
@endsection
