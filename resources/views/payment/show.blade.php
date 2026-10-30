<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('components.pwa')
    <title>{{ __('billing.payment_title') }} - Valola</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300..700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script>
        const saved = localStorage.getItem('theme');
        if (saved) document.documentElement.setAttribute('data-theme', saved);
    </script>
    @vite(['resources/css/app-main.css'])
    <style>
        .register{display:flex;flex-direction:column;min-height:100dvh;align-items:center;justify-content:center;padding:var(--space-6);background:var(--color-bg)}
        .register-card{width:100%;max-width:24rem;background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-xl);padding:var(--space-8);box-shadow:var(--shadow-lg)}
        .register-logo{display:flex;align-items:center;justify-content:center;gap:var(--space-3);margin-bottom:var(--space-8);text-decoration:none;color:var(--color-text)}
        .register-logo-text{font-size:var(--text-sm);font-weight:600;letter-spacing:-.01em}
        .register-title{font-size:var(--text-lg);font-weight:700;text-align:center;margin-bottom:var(--space-2);color:var(--color-text)}
        .register-sub{font-size:var(--text-sm);color:var(--color-text-muted);text-align:center;margin-bottom:var(--space-6)}
        .register-theme{position:fixed;top:var(--space-4);right:var(--space-4);display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:var(--radius-md);color:var(--color-text-muted);background:var(--color-surface);border:1px solid var(--color-border);cursor:pointer;transition:all var(--transition);box-shadow:var(--shadow-sm)}
        .register-theme:hover{background:var(--color-surface-dynamic);color:var(--color-text)}
        .register-error{display:flex;align-items:center;gap:var(--space-2);padding:var(--space-3) var(--space-4);border-radius:var(--radius-lg);margin-bottom:var(--space-4);font-size:var(--text-sm);background:var(--color-error-highlight);color:var(--color-error);border:1px solid var(--color-error)}
        .register-btn{width:100%;display:flex;align-items:center;justify-content:center;gap:var(--space-2);padding:var(--space-3) var(--space-5);border-radius:var(--radius-md);font-size:var(--text-sm);font-weight:500;cursor:pointer;transition:all var(--transition);border:none;min-height:44px;background:var(--color-primary);color:#fff;margin-top:var(--space-4)}
        .register-btn:hover{background:var(--color-primary-hover)}

        .payment-summary{background:var(--color-surface-2);border:1px solid var(--color-border);border-radius:var(--radius-lg);padding:var(--space-5);margin-bottom:var(--space-6)}
        .payment-total{margin-bottom:var(--space-5);padding:var(--space-5);border:1px solid var(--color-primary);border-radius:var(--radius-lg);background:var(--color-primary-highlight);text-align:center}
        .payment-total-label{font-size:var(--text-xs);font-weight:600;letter-spacing:.05em;text-transform:uppercase;color:var(--color-text-muted)}
        .payment-total-value{margin-top:var(--space-1);font-family:var(--font-mono);font-size:var(--text-2xl);font-weight:700;color:var(--color-primary)}
        .payment-total-detail{margin-top:var(--space-1);font-size:var(--text-sm);color:var(--color-text-muted)}
        .payment-row{display:flex;justify-content:space-between;align-items:center;padding:var(--space-2) 0;font-size:var(--text-sm)}
        .payment-row.total{border-top:1px solid var(--color-border);margin-top:var(--space-2);padding-top:var(--space-3);font-weight:600}
        .payment-label{color:var(--color-text-muted)}
        .payment-value{color:var(--color-text);font-family:var(--font-mono)}

        .payment-pending{display:flex;align-items:center;gap:var(--space-3);padding:var(--space-4);background:var(--color-primary-highlight);border:1px solid var(--color-primary);border-radius:var(--radius-lg);margin-bottom:var(--space-6);font-size:var(--text-sm);color:var(--color-primary)}
        .payment-pending svg{flex-shrink:0;animation:spin 1.5s linear infinite}
        @keyframes spin{from{transform:rotate(0deg)}to{transform:rotate(360deg)}}

        .payment-success{display:flex;align-items:center;gap:var(--space-3);padding:var(--space-4);background:var(--color-success-highlight);border:1px solid var(--color-success);border-radius:var(--radius-lg);margin-bottom:var(--space-6);font-size:var(--text-sm);color:var(--color-success)}
        .register-footer{margin-top:var(--space-6);text-align:center;font-size:var(--text-xs);color:var(--color-text-faint)}
        .register-footer a{color:var(--color-primary);text-decoration:none}
        .register-footer a:hover{text-decoration:underline}
    </style>
</head>
<body>
    <button class="register-theme" onclick="toggleTheme()" aria-label="{{ __('billing.switch_theme') }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
    </button>

    <div class="register">
        <div class="register-card">
            <a href="/" class="register-logo">
                <span class="register-logo-text">Valola</span>
            </a>

            <div class="register-title">{{ __('billing.payment_title') }}</div>
            <div class="register-sub">{{ __('billing.payment_subtitle') }}</div>

            @if(session('error'))
                <div class="register-error">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    {{ session('error') }}
                </div>
            @endif

            @if(!empty($pending))
                <div class="payment-pending">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <div>
                        <strong>{{ __('billing.payment_pending') }}</strong><br>
                        {{ __('billing.payment_pending_text') }}
                    </div>
                </div>
            @endif

            <div class="payment-total">
                <div class="payment-total-label">{{ __('billing.monthly_total') }}</div>
                <div class="payment-total-value">{{ number_format((float) $paymentInfo['amount'], 2, ',', '.') }} EUR</div>
                <div class="payment-total-detail">{{ $paymentInfo['licensed_users'] }} Benutzer x 25,00 EUR pro Monat</div>
            </div>

            <div class="payment-summary">
                <div class="payment-row">
                    <span class="payment-label">{{ __('billing.licenses') }}</span>
                    <span class="payment-value">{{ $paymentInfo['licensed_users'] }} {{ __('billing.licenses') }}</span>
                </div>
                <div class="payment-row">
                    <span class="payment-label">{{ __('billing.company') }}</span>
                    <span class="payment-value">{{ $tenant->company ?? $tenant->name }}</span>
                </div>
                <div class="payment-row">
                    <span class="payment-label">{{ __('billing.price') }}</span>
                    <span class="payment-value">25 EUR / {{ __('billing.licenses') }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('payment.checkout') }}">
                @csrf
                <button type="submit" class="register-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                    {{ __('billing.pay_now') }}
                </button>
            </form>

            <div class="register-footer">
                Powered by <a href="https://www.mollie.com" target="_blank" rel="noopener">Mollie</a>
            </div>
        </div>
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
