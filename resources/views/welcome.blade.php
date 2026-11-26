<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('components.pwa')
    <title>{{ __('shared.landing_title') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300..700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script>
        const saved = localStorage.getItem('theme');
        if (saved) document.documentElement.setAttribute('data-theme', saved);
    </script>
    @vite(['resources/css/app-main.css'])
    <style>
        .lp{display:flex;flex-direction:column;min-height:100dvh}
        .lp-nav{display:flex;align-items:center;justify-content:space-between;padding:var(--space-4) var(--space-8);background:var(--color-surface);border-bottom:1px solid var(--color-border)}
        .lp-nav-logo{display:flex;align-items:center;gap:var(--space-3);text-decoration:none;color:var(--color-text)}
        .lp-nav-logo svg{color:var(--color-primary)}
        .lp-nav-brand{font-size:var(--text-sm);font-weight:600;letter-spacing:-.01em}
        .lp-nav-links{display:flex;align-items:center;gap:var(--space-4)}
        .lp-nav-link{font-size:var(--text-sm);color:var(--color-text-muted);text-decoration:none;padding:var(--space-2) var(--space-3);border-radius:var(--radius-md);transition:all var(--transition)}
        .lp-nav-link:hover{color:var(--color-text);background:var(--color-surface-dynamic)}
        .lp-hero{display:flex;flex-direction:column;align-items:center;text-align:center;padding:var(--space-16) var(--space-8) var(--space-12);max-width:58rem;margin:0 auto}
        .lp-hero-badge{display:inline-flex;align-items:center;gap:var(--space-2);font-size:var(--text-xs);font-family:var(--font-mono);font-weight:500;color:var(--color-primary);background:var(--color-primary-highlight);padding:var(--space-1) var(--space-3);border-radius:var(--radius-full);margin-bottom:var(--space-6);border:1px solid var(--color-primary)}
        .lp-hero h1{font-size:clamp(2rem,1.5rem + 2.5vw,3.5rem);font-weight:700;letter-spacing:-.03em;line-height:1.15;margin-bottom:var(--space-5);color:var(--color-text)}
        .lp-hero h1 span{color:var(--color-primary)}
        .lp-hero p{font-size:var(--text-lg);color:var(--color-text-muted);max-width:44ch;margin-bottom:var(--space-8);line-height:1.6}
        .lp-hero-actions{display:flex;gap:var(--space-3);flex-wrap:wrap;justify-content:center}
        .lp-hero-visual{margin-top:var(--space-12);width:100%;max-width:640px;background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-xl);overflow:hidden;box-shadow:var(--shadow-lg)}
        .lp-hero-bar{display:flex;align-items:center;gap:var(--space-2);padding:var(--space-3) var(--space-4);background:var(--color-surface-offset);border-bottom:1px solid var(--color-border)}
        .lp-hero-dot{width:10px;height:10px;border-radius:var(--radius-full)}
        .lp-hero-dot.r{background:var(--color-error)}.lp-hero-dot.y{background:var(--color-warning)}.lp-hero-dot.g{background:var(--color-success)}
        .lp-hero-content{padding:var(--space-6)}
        .lp-hero-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:var(--space-4);margin-bottom:var(--space-5)}
        .lp-invoice-ready{display:flex;align-items:center;gap:var(--space-3);margin-top:var(--space-5);padding:var(--space-4);border:1px solid color-mix(in srgb,var(--color-success) 45%,var(--color-border));border-radius:var(--radius-lg);background:color-mix(in srgb,var(--color-success) 8%,var(--color-surface));text-align:left}.lp-invoice-ready strong{display:block;font-size:var(--text-sm);color:var(--color-text)}.lp-invoice-ready span{display:block;margin-top:2px;font-size:var(--text-xs);color:var(--color-text-muted)}
        .lp-section{padding:var(--space-16) var(--space-8);max-width:64rem;margin:0 auto}
        .lp-section-label{font-size:var(--text-xs);font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--color-primary);margin-bottom:var(--space-3)}
        .lp-section-title{font-size:var(--text-xl);font-weight:700;letter-spacing:-.02em;margin-bottom:var(--space-3);color:var(--color-text)}
        .lp-section-desc{font-size:var(--text-base);color:var(--color-text-muted);max-width:50ch;margin-bottom:var(--space-10);line-height:1.6}
        .lp-features{display:grid;grid-template-columns:repeat(2,1fr);gap:var(--space-6)}
        .lp-feature{background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-xl);padding:var(--space-6);transition:box-shadow var(--transition),border-color var(--transition)}
        .lp-feature:hover{box-shadow:var(--shadow-md);border-color:var(--color-primary)}
        .lp-feature-portal{grid-column:1 / -1;display:grid;grid-template-columns:auto 1fr;column-gap:var(--space-4);align-items:start;background:var(--color-primary-highlight)}
        .lp-feature-portal .lp-feature-icon{grid-row:span 2;margin-bottom:0}
        .lp-feature-icon{width:40px;height:40px;display:flex;align-items:center;justify-content:center;border-radius:var(--radius-lg);background:var(--color-primary-highlight);color:var(--color-primary);margin-bottom:var(--space-4)}
        .lp-feature h3{font-size:var(--text-base);font-weight:600;margin-bottom:var(--space-2);color:var(--color-text)}
        .lp-feature p{font-size:var(--text-sm);color:var(--color-text-muted);line-height:1.6}
        .lp-service{max-width:64rem;margin:0 auto;padding:0 var(--space-8) var(--space-16)}.lp-service-shell{position:relative;overflow:hidden;padding:clamp(var(--space-6),5vw,var(--space-10));border-radius:var(--radius-xl);background:var(--color-text);color:var(--color-surface);box-shadow:var(--shadow-lg)}.lp-service-shell::after{content:"";position:absolute;width:28rem;height:28rem;right:-12rem;top:-18rem;border:1px solid color-mix(in srgb,var(--color-primary) 65%,transparent);border-radius:50%;box-shadow:0 0 0 2.75rem color-mix(in srgb,var(--color-primary) 18%,transparent),0 0 0 5.5rem color-mix(in srgb,var(--color-primary) 9%,transparent)}.lp-service-copy{position:relative;z-index:1;max-width:38rem}.lp-service-copy .lp-section-label{color:var(--color-primary)}.lp-service-copy h2{font-size:clamp(1.5rem,1.2rem + 1.5vw,2.2rem);line-height:1.15;letter-spacing:-.03em;margin-bottom:var(--space-4)}.lp-service-copy>p{color:color-mix(in srgb,var(--color-surface) 72%,transparent);line-height:1.65}.lp-service-points{position:relative;z-index:1;display:grid;grid-template-columns:repeat(3,1fr);gap:var(--space-3);margin-top:var(--space-8)}.lp-service-point{padding:var(--space-4);border:1px solid color-mix(in srgb,var(--color-surface) 18%,transparent);border-radius:var(--radius-lg);background:color-mix(in srgb,var(--color-surface) 7%,transparent)}.lp-service-point b{display:block;font-family:var(--font-mono);font-size:var(--text-sm);color:var(--color-primary);margin-bottom:var(--space-2)}.lp-service-point span{font-size:var(--text-xs);line-height:1.5;color:color-mix(in srgb,var(--color-surface) 72%,transparent)}
        .lp-steps{display:grid;grid-template-columns:repeat(4,1fr);gap:var(--space-6);counter-reset:step}
        .lp-step{position:relative;text-align:center;counter-increment:step}
        .lp-step::before{content:counter(step);display:flex;align-items:center;justify-content:center;width:48px;height:48px;margin:0 auto var(--space-4);border-radius:var(--radius-full);background:var(--color-primary-highlight);color:var(--color-primary);font-size:var(--text-base);font-weight:700;font-family:var(--font-mono);border:2px solid var(--color-primary)}
        .lp-step h4{font-size:var(--text-sm);font-weight:600;margin-bottom:var(--space-2);color:var(--color-text)}
        .lp-step p{font-size:var(--text-xs);color:var(--color-text-muted);line-height:1.5}
        .lp-cta{display:flex;flex-direction:column;align-items:center;text-align:center;padding:var(--space-16) var(--space-8);background:var(--color-surface);border-top:1px solid var(--color-border)}
        .lp-cta h2{font-size:var(--text-xl);font-weight:700;letter-spacing:-.02em;margin-bottom:var(--space-3)}
        .lp-cta p{font-size:var(--text-base);color:var(--color-text-muted);margin-bottom:var(--space-6);max-width:40ch}
        .lp-footer{padding:var(--space-6) var(--space-8);border-top:1px solid var(--color-border);display:flex;align-items:center;justify-content:space-between;font-size:var(--text-xs);color:var(--color-text-faint)}
        .lp-footer a{color:var(--color-text-muted);text-decoration:none}
        .lp-footer a:hover{color:var(--color-primary)}
        .lp-mock-table{width:100%;border-collapse:collapse;font-size:var(--text-sm)}
        .lp-mock-table th{text-align:left;font-size:var(--text-xs);font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--color-text-faint);padding:var(--space-2) var(--space-3);border-bottom:1px solid var(--color-border)}
        .lp-mock-table td{padding:var(--space-3);border-bottom:1px solid var(--color-divider);color:var(--color-text)}
        .lp-mock-table tr:last-child td{border-bottom:none}
        .lp-theme-btn{display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:var(--radius-md);color:var(--color-text-muted);background:none;border:none;cursor:pointer;transition:all var(--transition)}
        .lp-theme-btn:hover{background:var(--color-surface-dynamic);color:var(--color-text)}
        .lp-locale{width:4.25rem;padding:var(--space-2);font-size:var(--text-xs);font-weight:600}
        @media(max-width:900px){.lp-features{grid-template-columns:1fr}.lp-steps{grid-template-columns:1fr 1fr}.lp-service-points{grid-template-columns:1fr}}@media(max-width:600px){.lp-nav{padding:var(--space-3) var(--space-4)}.lp-nav-links{gap:var(--space-1)}.lp-nav-links .lp-nav-link:not(.lp-login-link){display:none}.lp-hero{padding:var(--space-10) var(--space-4) var(--space-8)}.lp-hero-stats{grid-template-columns:1fr 1fr;gap:var(--space-3)}.lp-section,.lp-service{padding-left:var(--space-4);padding-right:var(--space-4)}.lp-section{padding-top:var(--space-10);padding-bottom:var(--space-10)}.lp-steps{grid-template-columns:1fr}.lp-footer{flex-direction:column;gap:var(--space-3);text-align:center}}@media(max-width:430px){.lp-nav{padding-inline:var(--space-3)}.lp-nav-brand{font-size:var(--text-xs)}.lp-nav-links{gap:0}.lp-locale{width:3.5rem}.lp-hero{padding:var(--space-8) var(--space-3) var(--space-6)}.lp-hero h1{font-size:clamp(1.8rem,8vw,2.25rem)}.lp-hero p{font-size:var(--text-base);margin-bottom:var(--space-6)}.lp-hero-actions{gap:var(--space-2)}.lp-hero-actions .btn{padding-inline:var(--space-4)}.lp-hero-visual{margin-top:var(--space-8)}.lp-hero-content{padding:var(--space-4)}.lp-mock-table th,.lp-mock-table td{padding-inline:var(--space-2)}.lp-mock-table th:nth-child(3),.lp-mock-table td:nth-child(3){display:none}.lp-service{padding-bottom:var(--space-10)}}
    </style>
</head>
<body>
<div class="lp">
    <nav class="lp-nav">
        <a href="/" class="lp-nav-logo">
            <span class="lp-nav-brand">Valola</span>
        </a>
        <div class="lp-nav-links">
            <a href="#features" class="lp-nav-link">{{ __('shared.features') }}</a>
            <a href="#service" class="lp-nav-link">{{ __('shared.landing_service_nav') }}</a>
            <a href="{{ route('customer.login') }}" class="lp-nav-link">{{ __('shared.customer_login') }}</a>
            <form method="POST" action="{{ route('locale.update') }}">
                @csrf
                <select name="locale" class="inp lp-locale" aria-label="{{ __('shared.language') }}" onchange="this.form.submit()">
                    <option value="de" @selected(app()->getLocale() === 'de')>DE</option>
                    <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
                </select>
            </form>
            <button class="lp-theme-btn" onclick="toggleTheme()" aria-label="{{ __('shared.theme_switch') }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
            </button>
            <a href="{{ route('login') }}" class="lp-nav-link lp-login-link">{{ __('shared.login') }}</a>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">{{ __('shared.get_started') }}</a>
        </div>
    </nav>

    <section class="lp-hero">
         <div class="lp-hero-badge">{{ __('shared.landing_hero_badge') }}</div>
        <h1>{{ __('shared.landing_hero_title') }}<br><span>{{ __('shared.landing_hero_title_accent') }}</span></h1>
         <p>{{ __('shared.landing_hero_description') }}</p>
        <div class="lp-hero-actions">
            <a href="{{ route('register') }}" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                {{ __('shared.start_now') }}
            </a>
            <a href="{{ route('login') }}" class="btn btn-secondary">{{ __('shared.login') }}</a>
            <a href="#features" class="btn btn-secondary">{{ __('shared.learn_more') }}</a>
        </div>

        <div class="lp-hero-visual">
            <div class="lp-hero-bar">
                <div class="lp-hero-dot r"></div>
                <div class="lp-hero-dot y"></div>
                <div class="lp-hero-dot g"></div>
                <span style="font-size:var(--text-xs);color:var(--color-text-faint);margin-left:var(--space-2);font-family:var(--font-mono)">Valola - {{ __('shared.dashboard') }}</span>
            </div>
            <div class="lp-hero-content">
                <div class="lp-hero-stats">
                    <div class="stat-card">
                        <div class="stat-label">{{ __('shared.landing_stat_service_jobs') }}</div>
                        <div class="stat-value primary">8</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">{{ __('shared.landing_stat_service_time') }}</div>
                        <div class="stat-value">18,5 h</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">{{ __('shared.landing_stat_service_km') }}</div>
                        <div class="stat-value warning">124</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">{{ __('shared.landing_stat_service_material') }}</div>
                        <div class="stat-value success">6</div>
                    </div>
                </div>
                <div class="table-scroll">
                <table class="lp-mock-table">
                    <thead><tr><th>{{ __('shared.landing_table_area') }}</th><th>{{ __('shared.landing_table_task') }}</th><th>{{ __('shared.landing_table_time') }}</th><th>{{ __('shared.landing_table_status') }}</th></tr></thead>
                    <tbody>
                        <tr>
                            <td><b style="color:var(--color-primary)">{{ __('shared.landing_maintenance') }}</b><br><span class="article-sku">{{ __('shared.landing_today') }}</span></td>
                            <td>{{ __('shared.landing_task_maintenance') }}</td>
                            <td style="font-family:var(--font-mono)">02:15 h</td>
                            <td><span class="status-badge status-ok"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg> {{ __('shared.landing_done') }}</span></td>
                        </tr>
                        <tr>
                            <td><b style="color:var(--color-primary)">{{ __('shared.landing_field_service') }}</b><br><span class="article-sku">{{ __('shared.landing_today') }}</span></td>
                            <td>{{ __('shared.landing_task_field_service') }}</td>
                            <td style="font-family:var(--font-mono)">38 km</td>
                            <td><span class="status-badge status-warn"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> {{ __('shared.landing_ready_for_billing') }}</span></td>
                        </tr>
                    </tbody>
                </table>
                </div>
                <div class="lp-invoice-ready"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--color-success)" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="m8 15 2 2 5-5"/></svg><div><strong>{{ __('shared.landing_invoice_ready_title') }}</strong><span>{{ __('shared.landing_invoice_ready_description') }}</span></div></div>
            </div>
        </div>
    </section>

    <section class="lp-service" id="service">
        <div class="lp-service-shell"><div class="lp-service-copy"><div class="lp-section-label">{{ __('shared.landing_service_label') }}</div><h2>{{ __('shared.landing_service_title') }}</h2><p>{{ __('shared.landing_service_description') }}</p></div><div class="lp-service-points"><div class="lp-service-point"><b>{{ __('shared.landing_service_point_one_value') }}</b><span>{{ __('shared.landing_service_point_one_text') }}</span></div><div class="lp-service-point"><b>{{ __('shared.landing_service_point_two_value') }}</b><span>{{ __('shared.landing_service_point_two_text') }}</span></div><div class="lp-service-point"><b>{{ __('shared.landing_service_point_three_value') }}</b><span>{{ __('shared.landing_service_point_three_text') }}</span></div></div></div>
    </section>

    <section class="lp-section" id="features">
        <div class="lp-section-label">{{ __('shared.features') }}</div>
        <div class="lp-section-title">{{ __('shared.landing_features_title') }}</div>
        <div class="lp-section-desc">{{ __('shared.landing_features_description') }}</div>
        <div class="lp-features">
            <div class="lp-feature">
                <div class="lp-feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <h3>{{ __('shared.landing_feature_customers_title') }}</h3>
                <p>{{ __('shared.landing_feature_customers_description') }}</p>
            </div>
            <div class="lp-feature">
                <div class="lp-feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                </div>
                <h3>{{ __('shared.landing_feature_products_title') }}</h3>
                <p>{{ __('shared.landing_feature_products_description') }}</p>
            </div>
            <div class="lp-feature">
                <div class="lp-feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </div>
                <h3>{{ __('shared.landing_feature_billing_title') }}</h3>
                <p>{{ __('shared.landing_feature_billing_description') }}</p>
            </div>
            <div class="lp-feature">
                <div class="lp-feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                </div>
                <h3>{{ __('shared.landing_feature_support_title') }}</h3>
                <p>{{ __('shared.landing_feature_support_description') }}</p>
            </div>
            <div class="lp-feature">
                <div class="lp-feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </div>
                <h3>{{ __('shared.landing_feature_email_title') }}</h3>
                <p>{{ __('shared.landing_feature_email_description') }}</p>
            </div>
            <div class="lp-feature">
                <div class="lp-feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h18v18H3z"/><path d="M8 3v4m8-4v4M7 12h4m-4 4h7"/></svg>
                </div>
                <h3>{{ __('shared.landing_feature_projects_title') }}</h3>
                <p>{{ __('shared.landing_feature_projects_description') }}</p>
            </div>
            <div class="lp-feature">
                <div class="lp-feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </div>
                <h3>{{ __('shared.landing_feature_time_title') }}</h3>
                <p>{{ __('shared.landing_feature_time_description') }}</p>
            </div>
            <div class="lp-feature lp-feature-portal">
                <div class="lp-feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l3 2"/><path d="M12 3v2M21 12h-2M12 21v-2M3 12h2"/></svg>
                </div>
                <h3>{{ __('shared.landing_feature_more_title') }}</h3>
                <p>{{ __('shared.landing_feature_more_description') }}</p>
            </div>
        </div>
    </section>

    <section class="lp-section" id="workflow" style="background:var(--color-surface);border-top:1px solid var(--color-border);border-bottom:1px solid var(--color-border)">
        <div class="lp-section-label">{{ __('shared.workflow') }}</div>
        <div class="lp-section-title">{{ __('shared.landing_workflow_title') }}</div>
        <div class="lp-section-desc">{{ __('shared.landing_workflow_description') }}</div>
        <div class="lp-steps">
            <div class="lp-step">
                <h4>{{ __('shared.landing_step_one_title') }}</h4>
                <p>{{ __('shared.landing_step_one_description') }}</p>
            </div>
            <div class="lp-step">
                <h4>{{ __('shared.landing_step_two_title') }}</h4>
                <p>{{ __('shared.landing_step_two_description') }}</p>
            </div>
            <div class="lp-step">
                <h4>{{ __('shared.landing_step_three_title') }}</h4>
                <p>{{ __('shared.landing_step_three_description') }}</p>
            </div>
            <div class="lp-step">
                <h4>{{ __('shared.landing_step_four_title') }}</h4>
                <p>{{ __('shared.landing_step_four_description') }}</p>
            </div>
        </div>
    </section>

    <section class="lp-cta">
        <h2>{{ __('shared.landing_cta_title') }}</h2>
        <p>{{ __('shared.landing_cta_description') }}</p>
        <a href="{{ route('register') }}" class="btn btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
            {{ __('shared.start_now') }}
        </a>
    </section>

    <footer class="lp-footer">
        <span>Valola v1.0</span>
        <div style="display:flex;gap:var(--space-4);flex-wrap:wrap;justify-content:center">
            <a href="{{ route('legal.imprint') }}">{{ __('shared.imprint') }}</a>
            <a href="{{ route('legal.privacy') }}">{{ __('shared.privacy') }}</a>
            <a href="{{ route('legal.terms') }}">{{ __('shared.terms') }}</a>
        </div>
    </footer>
</div>

<script>
function toggleTheme() {
    const h = document.documentElement;
    const cur = h.getAttribute('data-theme');
    const next = cur === 'dark' ? 'light' : 'dark';
    h.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
}
</script>
</body>
</html>
