<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('components.pwa')
    <title>{{ __('shared.avv_title') }} - Valola</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300..700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>
        const saved = localStorage.getItem('theme');
        if (saved) document.documentElement.setAttribute('data-theme', saved);
    </script>
    @vite(['resources/css/app-main.css'])
    <style>
        /* Keep the onboarding flow legible if the shared Vite stylesheet is unavailable. */
        :root,[data-theme="light"]{--color-bg:#f7f6f2;--color-surface:#f9f8f5;--color-surface-2:#fff;--color-surface-dynamic:#e6e4df;--color-border:#d4d1ca;--color-text:#28251d;--color-text-muted:#7a7974;--color-text-faint:#bab9b4;--color-primary:#01696f;--color-primary-hover:#0c4e54;--color-primary-highlight:#cedcd8;--color-success:#437a22;--color-success-highlight:#d4dfcc;--font-body:Inter,Helvetica Neue,sans-serif;--font-mono:JetBrains Mono,monospace;--space-2:.5rem;--space-3:.75rem;--space-4:1rem;--space-5:1.25rem;--space-6:1.5rem;--space-8:2rem;--space-10:2.5rem;--radius-md:.5rem;--radius-lg:.75rem;--radius-xl:1rem;--radius-full:9999px;--shadow-sm:0 1px 2px rgb(40 37 29 / 6%)}
        [data-theme="dark"]{--color-bg:#171614;--color-surface:#1c1b19;--color-surface-2:#201f1d;--color-surface-dynamic:#2d2c2a;--color-border:#393836;--color-text:#cdccca;--color-text-muted:#797876;--color-text-faint:#5a5957;--color-primary:#4f98a3;--color-primary-hover:#227f8b;--color-primary-highlight:#313b3b;--color-success:#6daa45;--color-success-highlight:#3a4435}
        body{min-height:100dvh;margin:0;font-family:var(--font-body);color:var(--color-text);background:var(--color-bg)}
        .icon-btn{display:flex;align-items:center;justify-content:center;width:36px;height:36px;padding:0;border:0;border-radius:var(--radius-md);background:transparent;color:var(--color-text-muted);cursor:pointer}
        .icon-btn:hover{background:var(--color-surface-dynamic);color:var(--color-text)}
        .stepper{display:flex;align-items:center;padding:var(--space-4) var(--space-6);border:1px solid var(--color-border);border-radius:var(--radius-xl);background:var(--color-surface)}
        .step{position:relative;display:flex;flex:1;flex-direction:column;align-items:center;gap:var(--space-2)}
        .step::after{position:absolute;top:18px;right:calc(-50% + 18px);left:calc(50% + 18px);height:1px;background:var(--color-border);content:""}
        .step:last-child::after{display:none}.step-circle{position:relative;z-index:1;display:grid;place-items:center;width:36px;height:36px;border:2px solid var(--color-border);border-radius:var(--radius-full);background:var(--color-surface-dynamic);color:var(--color-text-muted);font-size:.875rem;font-weight:600}.step.done .step-circle{border-color:var(--color-success);background:var(--color-success-highlight);color:var(--color-success)}.step.active .step-circle{border-color:var(--color-primary);background:var(--color-primary-highlight);color:var(--color-primary)}.step-label{font-size:.75rem;color:var(--color-text-muted)}.step.done .step-label,.step.active .step-label{color:var(--color-text)}
        .card{padding:var(--space-6);border:1px solid var(--color-border);border-radius:var(--radius-xl);background:var(--color-surface);box-shadow:var(--shadow-sm)}
        .badge{display:inline-flex;padding:2px 8px;border-radius:var(--radius-full);font-family:var(--font-mono);font-size:.75rem;font-weight:500}.badge-auto{background:var(--color-success-highlight);color:var(--color-success)}
        .btn{display:inline-flex;align-items:center;gap:var(--space-2);min-height:40px;padding:var(--space-2) var(--space-5);border:0;border-radius:var(--radius-md);font-size:.875rem;font-weight:500;cursor:pointer}.btn-primary{background:var(--color-primary);color:#fff}.btn-primary:hover{background:var(--color-primary-hover)}
        .avv-shell{min-height:100dvh;background:var(--color-bg)}
        .avv-topbar{height:56px;padding:0 var(--space-6);display:flex;align-items:center;border-bottom:1px solid var(--color-border);background:var(--color-surface);box-shadow:var(--shadow-sm)}
        .avv-logo{display:flex;align-items:center;gap:var(--space-3);text-decoration:none;color:var(--color-text);font-size:var(--text-sm);font-weight:600;letter-spacing:-.01em}
        .avv-logo-mark{display:grid;place-items:center;width:28px;height:28px;border-radius:var(--radius-md);background:var(--color-primary);color:#fff}
        .avv-topbar-actions{margin-left:auto;display:flex;align-items:center;gap:var(--space-3)}
        .avv-company{font-size:var(--text-xs);font-family:var(--font-mono);color:var(--color-text-muted)}
        .avv-main{width:100%;max-width:60rem;margin:0 auto;padding:var(--space-10) var(--space-6)}
        .avv-heading{margin-bottom:var(--space-8)}
        .avv-title{font-size:var(--text-xl);font-weight:700;letter-spacing:-.02em;line-height:1.2;color:var(--color-text);margin:0 0 var(--space-2)}
        .avv-subtitle{max-width:62ch;font-size:var(--text-sm);color:var(--color-text-muted)}
        .avv-stepper{margin-bottom:var(--space-6)}
        .avv-card{margin-bottom:0}
        .avv-card-header{display:flex;align-items:flex-start;justify-content:space-between;gap:var(--space-4);margin-bottom:var(--space-5)}
        .avv-card-title{display:flex;align-items:center;gap:var(--space-2);font-size:var(--text-base);font-weight:600;color:var(--color-text)}
        .avv-card-title i{color:var(--color-primary)}
        .avv-contract{max-height:46vh;overflow:auto;padding:var(--space-5);border:1px solid var(--color-border);border-radius:var(--radius-lg);background:var(--color-surface-2);color:var(--color-text-muted);font-size:var(--text-sm);line-height:1.65}
        .avv-contract h2{margin:var(--space-5) 0 var(--space-2);font-size:var(--text-sm);font-weight:600;color:var(--color-text)}
        .avv-contract h2:first-child{margin-top:0}
        .avv-contract p{margin:0 0 var(--space-3)}
        .avv-consent{display:flex;gap:var(--space-3);align-items:flex-start;margin-top:var(--space-5);padding:var(--space-4);border:1px solid var(--color-primary);border-radius:var(--radius-lg);background:var(--color-primary-highlight);font-size:var(--text-sm);color:var(--color-text)}
        .avv-consent input{width:1.1rem;height:1.1rem;flex:0 0 auto;margin-top:.15rem;accent-color:var(--color-primary)}
        .avv-error{margin-top:var(--space-3);font-size:var(--text-sm);color:var(--color-error)}
        .avv-actions{display:flex;align-items:center;justify-content:space-between;gap:var(--space-4);margin-top:var(--space-5)}
        .avv-hint{font-size:var(--text-xs);color:var(--color-text-faint)}
        @media (max-width:600px){.avv-topbar{padding:0 var(--space-4)}.avv-company{display:none}.avv-main{padding:var(--space-6) var(--space-4)}.avv-card{padding:var(--space-4)}.avv-actions{align-items:stretch;flex-direction:column}.avv-actions .btn{justify-content:center}.stepper{padding:var(--space-4)}.step::after{display:none}}
    </style>
</head>
<body>
    <div class="avv-shell">
        <header class="avv-topbar">
            <a class="avv-logo" href="/">
                <span class="avv-logo-mark"><i data-lucide="layers-3" width="16" height="16"></i></span>
                <span>Valola</span>
            </a>
            <div class="avv-topbar-actions">
                <span class="avv-company">{{ $tenant->company }}</span>
                <button class="icon-btn" type="button" onclick="toggleTheme()" aria-label="{{ __('shared.theme_switch') }}">
                    <i data-lucide="sun" width="18" height="18"></i>
                </button>
            </div>
        </header>

        <main class="avv-main">
            <div class="avv-heading">
                <h1 class="avv-title">{{ __('shared.avv_title') }}</h1>
                <p class="avv-subtitle">{{ __('shared.avv_description') }}</p>
            </div>

            <div class="stepper avv-stepper" aria-label="{{ __('shared.registration_progress') }}">
                <div class="step done"><span class="step-circle"><i data-lucide="check" width="16" height="16"></i></span><span class="step-label">{{ __('shared.package') }}</span></div>
                <div class="step done"><span class="step-circle"><i data-lucide="check" width="16" height="16"></i></span><span class="step-label">{{ __('shared.account') }}</span></div>
                <div class="step active"><span class="step-circle">3</span><span class="step-label">AVV</span></div>
                <div class="step"><span class="step-circle">4</span><span class="step-label">{{ __('shared.payment') }}</span></div>
            </div>

            <section class="card avv-card">
                <div class="avv-card-header">
                    <div class="avv-card-title"><i data-lucide="shield-check" width="20" height="20"></i> {{ __('shared.review_contract') }}</div>
                    <span class="badge badge-auto">Version {{ $version }}</span>
                </div>

                <article class="avv-contract">
                    <h2>1. Vertragsparteien</h2>
                    <p>Dieser Vertrag zur Auftragsverarbeitung nach Art. 28 DSGVO wird zwischen {{ $tenant->company }} als Verantwortlichem und Valola als Auftragsverarbeiter geschlossen.</p>

                    <h2>2. Gegenstand und Dauer</h2>
                    <p>Gegenstand ist die Bereitstellung der Valola-Software zur Verwaltung der durch den Verantwortlichen eingegebenen Geschäfts-, Kunden- und Nutzerdaten. Die Verarbeitung erfolgt für die Dauer des Hauptvertrags.</p>

                    <h2>3. Art und Zweck der Verarbeitung</h2>
                    <p>Valola verarbeitet personenbezogene Daten ausschließlich zur Bereitstellung, Wartung, Sicherung und technischen Weiterentwicklung der vereinbarten Software. Betroffene Personen können insbesondere Mitarbeitende, Kunden, Interessenten und Lieferanten des Verantwortlichen sein.</p>

                    <h2>4. Weisungsrecht und Vertraulichkeit</h2>
                    <p>Valola verarbeitet personenbezogene Daten nur auf dokumentierte Weisung des Verantwortlichen, sofern keine gesetzliche Verpflichtung zur Verarbeitung besteht. Personen mit Zugriff auf die Daten sind zur Vertraulichkeit verpflichtet.</p>

                    <h2>5. Technische und organisatorische Maßnahmen</h2>
                    <p>Valola trifft angemessene technische und organisatorische Maßnahmen gemäß Art. 32 DSGVO, um die Vertraulichkeit, Integrität, Verfügbarkeit und Belastbarkeit der Verarbeitungssysteme sicherzustellen.</p>

                    <h2>6. Unterauftragsverarbeiter</h2>
                    <p>Valola darf sorgfältig ausgewählte Unterauftragsverarbeiter zur Leistungserbringung einsetzen. Dabei werden die Datenschutzpflichten dieses Vertrags auch den Unterauftragsverarbeitern auferlegt.</p>

                    <h2>7. Unterstützung und Meldungen</h2>
                    <p>Valola unterstützt den Verantwortlichen im angemessenen Umfang bei Betroffenenanfragen, Datenschutz-Folgenabschätzungen und der Erfüllung von Meldepflichten. Verletzungen des Schutzes personenbezogener Daten werden unverzüglich gemeldet.</p>

                    <h2>8. Löschung und Kontrolle</h2>
                    <p>Nach Beendigung des Hauptvertrags werden personenbezogene Daten nach Weisung des Verantwortlichen gelöscht oder zurückgegeben, soweit keine gesetzliche Aufbewahrungspflicht entgegensteht. Der Verantwortliche darf die Einhaltung dieses Vertrags im angemessenen Umfang kontrollieren.</p>

                    <p><strong>Vertragsversion {{ $version }}</strong></p>
                </article>

                <form method="POST" action="{{ route('avv.accept') }}">
                    @csrf
                    <label class="avv-consent" for="avv_accepted">
                        <input id="avv_accepted" name="avv_accepted" type="checkbox" value="1" required>
                        <span>{{ __('shared.agree_avv', ['company' => $tenant->company]) }}</span>
                    </label>
                    @error('avv_accepted')
                        <div class="avv-error">{{ $message }}</div>
                    @enderror
                    <div class="avv-actions">
                        <span class="avv-hint">{{ __('shared.consent_documented') }}</span>
                        <button class="btn btn-primary" type="submit">
                            {{ __('shared.grant_consent') }} <i data-lucide="arrow-right" width="16" height="16"></i>
                        </button>
                    </div>
                </form>
            </section>
        </main>
    </div>
    <script>
    function toggleTheme() {
        const h = document.documentElement;
        h.setAttribute('data-theme', h.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
        localStorage.setItem('theme', h.getAttribute('data-theme'));
        lucide.createIcons();
    }
    document.addEventListener('DOMContentLoaded', () => lucide.createIcons());
    </script>
</body>
</html>
