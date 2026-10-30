@extends('layouts.app')

@section('title', 'Support-E-Mail')

@section('content')
@include('settings._navigation', ['activeSettingsTab' => 'support-email'])

<form method="POST" action="{{ route('support-email-settings.update') }}" id="formSettings">
    @csrf
    @method('PUT')

    {{-- IMAP Section --}}
    <div class="card" style="margin-bottom:var(--space-6)">
        <div class="card-title"><i data-lucide="inbox" width="16" height="16"></i> IMAP-Konfiguration (Eingehend)</div>
        <p style="font-size:var(--text-sm);color:var(--color-text-muted);margin-bottom:var(--space-4)">
            Eingehende E-Mails werden automatisch als Support-Tickets angelegt.
        </p>

        <div class="form-grid">
            <div class="field form-full">
                <label>IMAP Server <span class="req">*</span></label>
                <input type="text" name="imap_host" class="inp" placeholder="z.B. imap.gmail.com" value="{{ old('imap_host', $tenant->imap_host) }}">
            </div>
            <div class="field">
                <label>Port</label>
                <input type="number" name="imap_port" class="inp" placeholder="993" value="{{ old('imap_port', $tenant->imap_port ?? 993) }}">
            </div>
            <div class="field">
                <label>Verschl&uuml;sselung</label>
                <select name="imap_encryption" class="inp">
                    <option value="ssl" {{ old('imap_encryption', $tenant->imap_encryption ?? 'ssl') === 'ssl' ? 'selected' : '' }}>SSL</option>
                    <option value="tls" {{ old('imap_encryption', $tenant->imap_encryption) === 'tls' ? 'selected' : '' }}>TLS</option>
                    <option value="" {{ old('imap_encryption', $tenant->imap_encryption) === '' ? 'selected' : '' }}>Keine</option>
                </select>
            </div>
            <div class="field form-full">
                <label>E-Mail-Adresse / Benutzername <span class="req">*</span></label>
                <input type="text" name="imap_username" class="inp" placeholder="z.B. support@ihrefirma.de" value="{{ old('imap_username', $tenant->imap_username) }}">
            </div>
            <div class="field form-full">
                <label>Passwort</label>
                <input type="password" name="imap_password" class="inp" placeholder="{{ $tenant->imap_password ? '•••••••• (gesetzt — leer lassen zum Beibehalten)' : 'Passwort/App-Passwort eingeben' }}">
                <div class="field-hint">Leer lassen, um das bestehende Passwort beizubehalten.</div>
            </div>
            <div class="field form-full">
                <label>IMAP-Ordner</label>
                <input type="text" name="imap_folder" class="inp" placeholder="INBOX" value="{{ old('imap_folder', $tenant->imap_folder ?? 'INBOX') }}">
            </div>
        </div>

        <div class="field" style="margin-top:var(--space-3)">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                <input type="checkbox" name="imap_active" value="1" {{ old('imap_active', $tenant->imap_active) ? 'checked' : '' }} style="width:auto">
                Automatisch E-Mails abrufen (alle 5 Minuten)
            </label>
        </div>

        @if($tenant->imap_last_check)
            <p style="color:var(--text-muted);font-size:0.85rem;margin-top:var(--space-2)">
                Letzte Pr&uuml;fung: {{ $tenant->imap_last_check->format('d.m.Y H:i') }} Uhr
            </p>
        @endif

        <div style="margin-top:var(--space-4)">
            <button type="button" class="btn btn-secondary" onclick="testImap()">
                <i data-lucide="wifi" width="16" height="16"></i> IMAP-Verbindung testen
            </button>
        </div>
        <div id="resultImap" style="margin-top:var(--space-4)"></div>

        <div style="margin-top:var(--space-5);padding-top:var(--space-5);border-top:1px solid var(--color-border)">
            <div class="card-title"><i data-lucide="history" width="16" height="16"></i> E-Mails rückwirkend abrufen</div>
            <p class="field-hint" style="margin:var(--space-2) 0 var(--space-3)">Ruft alle E-Mails ab dem gewählten Datum bis heute ab. Bereits neu importierte E-Mails werden übersprungen.</p>
            <div style="display:flex;align-items:end;gap:var(--space-3);flex-wrap:wrap">
                <div class="field" style="margin:0"><label for="fetchFromDate">Ab Datum</label><input type="date" id="fetchFromDate" name="from_date" form="fetchFromDateForm" class="inp" max="{{ now()->toDateString() }}" required></div>
                <button type="submit" form="fetchFromDateForm" class="btn btn-secondary"><i data-lucide="download" width="16" height="16"></i> E-Mails abrufen</button>
            </div>
        </div>
    </div>

    {{-- SMTP Section --}}
    <div class="card" style="margin-bottom:var(--space-6)">
        <div class="card-title"><i data-lucide="send" width="16" height="16"></i> SMTP-Konfiguration (Ausgehend)</div>
        <p style="font-size:var(--text-sm);color:var(--color-text-muted);margin-bottom:var(--space-4)">
            Konfiguriere den E-Mail-Versand f&uuml;r Support-Antworten an Kunden.
        </p>

        <div class="form-grid">
            <div class="field form-full">
                <label>SMTP Host <span class="req">*</span></label>
                <input type="text" name="support_smtp_host" class="inp" placeholder="z.B. smtp.gmail.com" value="{{ old('support_smtp_host', $tenant->support_smtp_host) }}">
            </div>
            <div class="field">
                <label>SMTP Port <span class="req">*</span></label>
                <input type="number" name="support_smtp_port" class="inp" placeholder="587" value="{{ old('support_smtp_port', $tenant->support_smtp_port ?? 587) }}">
            </div>
            <div class="field">
                <label>Verschl&uuml;sselung <span class="req">*</span></label>
                <select name="support_smtp_encryption" class="inp">
                    <option value="tls" {{ old('support_smtp_encryption', $tenant->support_smtp_encryption ?? 'tls') === 'tls' ? 'selected' : '' }}>TLS</option>
                    <option value="ssl" {{ old('support_smtp_encryption', $tenant->support_smtp_encryption) === 'ssl' ? 'selected' : '' }}>SSL</option>
                    <option value="none" {{ old('support_smtp_encryption', $tenant->support_smtp_encryption) === 'none' ? 'selected' : '' }}>Keine</option>
                </select>
            </div>
            <div class="field">
                <label>Absender-Name <span class="req">*</span></label>
                <input type="text" name="support_smtp_from_name" class="inp" placeholder="z.B. Support" value="{{ old('support_smtp_from_name', $tenant->support_smtp_from_name) }}">
            </div>
            <div class="field form-full">
                <label>Benutzername</label>
                <input type="text" name="support_smtp_username" class="inp" placeholder="z.B. support@gmail.com" value="{{ old('support_smtp_username', $tenant->support_smtp_username) }}">
            </div>
            <div class="field form-full">
                <label>Passwort</label>
                <input type="password" name="support_smtp_password" class="inp" placeholder="{{ $tenant->support_smtp_password ? '•••••••• (gesetzt — leer lassen zum Beibehalten)' : 'Passwort eingeben' }}">
                <div class="field-hint">Leer lassen, um das bestehende Passwort beizubehalten.</div>
            </div>
            <div class="field form-full">
                <label>Absender-Adresse <span class="req">*</span></label>
                <input type="email" name="support_smtp_from_address" class="inp" placeholder="z.B. support@ihrefirma.de" value="{{ old('support_smtp_from_address', $tenant->support_smtp_from_address) }}">
            </div>
        </div>

        <div style="display:flex;gap:var(--space-3);margin-top:var(--space-4)">
            <button type="button" class="btn btn-secondary" onclick="testSmtp()">
                <i data-lucide="send" width="16" height="16"></i> Test-E-Mail senden
            </button>
        </div>
        <div id="resultSmtp" style="margin-top:var(--space-4)"></div>
    </div>

    {{-- Submit --}}
    <div style="display:flex;gap:var(--space-3)">
        <button type="submit" class="btn btn-primary">
            <i data-lucide="save" width="16" height="16"></i> Alle Einstellungen speichern
        </button>
    </div>
</form>

<form id="fetchFromDateForm" method="POST" action="{{ route('support-email-settings.fetch-from-date') }}">
    @csrf
</form>

{{-- SMTP Test Modal --}}
<div id="smtpTestModal" class="modal-overlay" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:var(--space-4)">
            <div style="font-weight:600;font-size:var(--text-base)">Test-E-Mail senden</div>
            <button onclick="document.getElementById('smtpTestModal').classList.remove('open')" class="icon-btn" style="margin:0">
                <i data-lucide="x" width="16" height="16"></i>
            </button>
        </div>
        <p style="font-size:var(--text-sm);color:var(--color-text-muted);margin-bottom:var(--space-4)">
            An welche Adresse soll die Test-E-Mail gesendet werden?
        </p>
        <div class="field" style="margin-bottom:var(--space-4)">
            <input type="email" id="smtpTestEmail" class="inp" placeholder="test@example.com" value="{{ $tenant->support_smtp_from_address }}">
        </div>
        <div style="display:flex;gap:var(--space-3);justify-content:flex-end">
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('smtpTestModal').classList.remove('open')">Abbrechen</button>
            <button type="button" class="btn btn-primary" onclick="sendSmtpTest()">
                <i data-lucide="send" width="14" height="14"></i> Senden
            </button>
        </div>
    </div>
</div>

<style>
.modal-overlay{display:none;position:fixed;inset:0;z-index:100;background:rgba(0,0,0,.5);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:var(--space-6)}
.modal-overlay.open{display:flex}
.modal-card{width:100%;max-width:28rem;background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-xl);padding:var(--space-6);box-shadow:var(--shadow-lg)}
</style>
@endsection

@section('scripts')
<script>
async function testImap() {
    const el = document.getElementById('resultImap');
    const btn = event.target.closest('button');
    btn.disabled = true;
    btn.innerHTML = '<i data-lucide="loader" width="14" height="14"></i> Teste…';
    lucide.createIcons();

    try {
        const resp = await fetch('{{ route("support-email-settings.test-imap") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            }
        });
        const json = await resp.json();
        el.className = json.success ? 'alert alert-success' : 'alert alert-error';
        el.textContent = json.message;
    } catch (e) {
        el.className = 'alert alert-error';
        el.textContent = 'Fehler: ' + e.message;
    }
    btn.disabled = false;
    btn.innerHTML = '<i data-lucide="wifi" width="14" height="14"></i> IMAP-Verbindung testen';
    lucide.createIcons();
}

function testSmtp() {
    document.getElementById('smtpTestModal').classList.add('open');
}

async function sendSmtpTest() {
    const emailInput = document.getElementById('smtpTestEmail');
    const email = emailInput.value.trim();
    if (!email) {
        emailInput.focus();
        return;
    }

    const btn = document.querySelector('#smtpTestModal .btn-primary');
    btn.disabled = true;
    btn.innerHTML = '<i data-lucide="loader" width="14" height="14"></i> Sende…';
    lucide.createIcons();

    document.getElementById('smtpTestModal').classList.remove('open');

    const el = document.getElementById('resultSmtp');

    try {
        const resp = await fetch('{{ route("support-email-settings.test-smtp") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ TEST_EMAIL: email })
        });
        const json = await resp.json();
        el.className = json.success ? 'alert alert-success' : 'alert alert-error';
        el.textContent = json.message;
    } catch (e) {
        el.className = 'alert alert-error';
        el.textContent = 'Fehler: ' + e.message;
    }
    btn.disabled = false;
    btn.innerHTML = '<i data-lucide="send" width="14" height="14"></i> Senden';
    lucide.createIcons();
}
</script>
@endsection
