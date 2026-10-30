<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('shared.register') }} - {{ __('shared.customer_portal') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300..700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script>
        const saved = localStorage.getItem('theme');
        if (saved) document.documentElement.setAttribute('data-theme', saved);
    </script>
    @vite(['resources/css/app-main.css'])
    <style>
        .login{display:flex;flex-direction:column;min-height:100dvh;align-items:center;justify-content:center;padding:var(--space-6);background:var(--color-bg)}
        .login-card{width:100%;max-width:28rem;background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-xl);padding:var(--space-8);box-shadow:var(--shadow-lg)}
        .login-logo{display:flex;align-items:center;justify-content:center;gap:var(--space-3);margin-bottom:var(--space-8);text-decoration:none;color:var(--color-text)}
        .login-logo svg{color:var(--color-primary)}
        .login-logo-text{font-size:var(--text-sm);font-weight:600;letter-spacing:-.01em}
        .login-title{font-size:var(--text-lg);font-weight:700;text-align:center;margin-bottom:var(--space-2);color:var(--color-text)}
        .login-sub{font-size:var(--text-sm);color:var(--color-text-muted);text-align:center;margin-bottom:var(--space-6)}
        .login-field{display:flex;flex-direction:column;gap:var(--space-2);margin-bottom:var(--space-4)}
        .login-field label{font-size:var(--text-sm);font-weight:500;color:var(--color-text-muted)}
        .login-input{padding:var(--space-3) var(--space-4);border:1px solid var(--color-border);border-radius:var(--radius-md);background:var(--color-surface-2);font-size:var(--text-sm);color:var(--color-text);width:100%}
        .login-input:focus{border-color:var(--color-primary);outline:none}
        .login-input::placeholder{color:var(--color-text-faint)}
        .login-btn{width:100%;display:flex;align-items:center;justify-content:center;gap:var(--space-2);padding:var(--space-3) var(--space-5);border-radius:var(--radius-md);font-size:var(--text-sm);font-weight:500;cursor:pointer;transition:all var(--transition);border:none;min-height:44px;background:var(--color-primary);color:#fff;margin-top:var(--space-6)}
        .login-btn:hover{background:var(--color-primary-hover)}
        .login-btn:disabled{opacity:.4;cursor:not-allowed}
        .login-error{display:flex;align-items:center;gap:var(--space-2);padding:var(--space-3) var(--space-4);border-radius:var(--radius-lg);margin-bottom:var(--space-4);font-size:var(--text-sm);background:var(--color-error-highlight);color:var(--color-error);border:1px solid var(--color-error)}
        .login-footer{margin-top:var(--space-6);text-align:center;font-size:var(--text-xs);color:var(--color-text-faint)}
        .login-footer a{color:var(--color-primary);text-decoration:none}
        .login-footer a:hover{text-decoration:underline}
        .login-theme{position:fixed;top:var(--space-4);right:var(--space-4);display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:var(--radius-md);color:var(--color-text-muted);background:var(--color-surface);border:1px solid var(--color-border);cursor:pointer;transition:all var(--transition);box-shadow:var(--shadow-sm)}
        .login-theme:hover{background:var(--color-surface-dynamic);color:var(--color-text)}
        .register-divider{display:flex;align-items:center;gap:var(--space-3);margin:var(--space-5) 0 var(--space-4);color:var(--color-text-faint);font-size:var(--text-xs);font-weight:500;text-transform:uppercase;letter-spacing:.06em}
        .register-divider::before,.register-divider::after{content:'';flex:1;height:1px;background:var(--color-border)}
        .register-row{display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)}
    </style>
</head>
<body>
    <button class="login-theme" onclick="toggleTheme()" aria-label="{{ __('shared.theme_switch') }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
    </button>

    <div class="login">
        <div class="login-card">
            <a href="/" class="login-logo">
                <span class="login-logo-text">{{ __('shared.customer_portal') }}</span>
            </a>

            <div class="login-title">{{ __('shared.create_account') }}</div>
            <div class="login-sub">{{ __('shared.customer_register_description') }}</div>

            @if ($errors->any())
                <div class="login-error">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('customer.register') }}">
                @csrf
                <div class="login-field">
                    <label for="name">{{ __('shared.name') }} <span class="req">*</span></label>
                    <input type="text" id="name" name="name" class="login-input" placeholder="Max Mustermann" value="{{ old('name') }}" required autofocus autocomplete="name">
                </div>
                <div class="login-field">
                    <label for="email">{{ __('shared.email') }} <span class="req">*</span></label>
                    <input type="email" id="email" name="email" class="login-input" placeholder="max@mustermann.de" value="{{ old('email') }}" required autocomplete="email">
                </div>
                <div class="login-field">
                    <label for="password">{{ __('shared.password') }} <span class="req">*</span></label>
                    <input type="password" id="password" name="password" class="login-input" placeholder="{{ __('shared.min_8_characters') }}" required autocomplete="new-password">
                </div>
                <div class="login-field">
                    <label for="password_confirmation">{{ __('shared.password_confirmation') }} <span class="req">*</span></label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="login-input" placeholder="{{ __('shared.repeat_password') }}" required autocomplete="new-password">
                </div>

                <div class="register-divider">{{ __('shared.address_details_optional') }}</div>

                <div class="login-field">
                    <label for="phone">{{ __('shared.phone') }}</label>
                    <input type="tel" id="phone" name="phone" class="login-input" placeholder="+49 170 1234567" value="{{ old('phone') }}">
                </div>
                <div class="login-field">
                    <label for="company">{{ __('shared.company') }}</label>
                    <input type="text" id="company" name="company" class="login-input" placeholder="Firmenname GmbH" value="{{ old('company') }}">
                </div>
                <div class="login-field">
                    <label for="street">{{ __('shared.street') }}</label>
                    <input type="text" id="street" name="street" class="login-input" placeholder="Musterstraße 1" value="{{ old('street') }}">
                </div>
                <div class="register-row">
                    <div class="login-field" style="margin-bottom:0">
                        <label for="zip">{{ __('shared.zip') }}</label>
                        <input type="text" id="zip" name="zip" class="login-input" placeholder="12345" value="{{ old('zip') }}">
                    </div>
                    <div class="login-field" style="margin-bottom:0">
                        <label for="city">{{ __('shared.city') }}</label>
                        <input type="text" id="city" name="city" class="login-input" placeholder="Berlin" value="{{ old('city') }}">
                    </div>
                </div>
                <div class="register-row">
                    <div class="login-field" style="margin-bottom:0">
                        <label for="country">{{ __('shared.country') }}</label>
                        <select id="country" name="country" class="login-input">
                            <option value="DE" {{ old('country', 'DE') === 'DE' ? 'selected' : '' }}>{{ __('shared.germany') }}</option>
                            <option value="AT" {{ old('country') === 'AT' ? 'selected' : '' }}>{{ __('shared.austria') }}</option>
                            <option value="CH" {{ old('country') === 'CH' ? 'selected' : '' }}>{{ __('shared.switzerland') }}</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="login-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                    {{ __('shared.create_account') }}
                </button>
            </form>

            <p class="login-footer">
                <a href="{{ route('customer.login') }}">{{ __('shared.already_have_account_login') }}</a> · <a href="/">&larr; {{ __('shared.back') }}</a>
            </p>
        </div>
    </div>

    <script>
    function toggleTheme() {
        const h = document.documentElement;
        const cur = h.getAttribute('data-theme');
        const next = cur === 'dark' ? 'light' : 'dark';
        h.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
        lucide.createIcons();
    }
    document.addEventListener('DOMContentLoaded', () => lucide.createIcons());
    </script>
</body>
</html>
