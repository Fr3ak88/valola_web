<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('shared.accept_invitation') }} - {{ __('shared.customer_portal') }}</title>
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
        .login-card{width:100%;max-width:24rem;background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-xl);padding:var(--space-8);box-shadow:var(--shadow-lg)}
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
        .login-footer{margin-top:var(--space-6);text-align:center;font-size:var(--text-xs);color:var(--color-text-faint)}
        .login-footer a{color:var(--color-primary);text-decoration:none}
        .login-footer a:hover{text-decoration:underline}
    </style>
</head>
<body>
    <div class="login">
        <div class="login-card">
            <div class="login-title">{{ __('shared.accept_invitation') }}</div>
            <div class="login-sub">{{ __('shared.invited_by', ['company' => $customer->tenant->company ?? __('shared.our_team')]) }}</div>

            @if ($errors->any())
                <div class="login-error" style="display:flex;align-items:center;gap:var(--space-2);padding:var(--space-3) var(--space-4);border-radius:var(--radius-lg);margin-bottom:var(--space-4);font-size:var(--text-sm);background:var(--color-error-highlight);color:var(--color-error);border:1px solid var(--color-error)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('customer.invite.accept', $customer->invite_token) }}">
                @csrf
                <input type="hidden" name="email" value="{{ $customer->email }}">

                <div class="login-field">
                    <label for="password">{{ __('shared.password') }}</label>
                    <input type="password" id="password" name="password" class="login-input" placeholder="Min. 8 Zeichen" required autocomplete="new-password">
                </div>

                <div class="login-field">
                    <label for="password_confirmation">{{ __('shared.password_confirmation') }}</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="login-input" placeholder="Passwort wiederholen" required autocomplete="new-password">
                </div>

                <button type="submit" class="login-btn">
                    {{ __('shared.activate_account') }}
                </button>
            </form>

            <div class="login-footer">
                <a href="{{ route('customer.login') }}">{{ __('shared.already_have_account_login') }}</a>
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
    document.addEventListener('DOMContentLoaded', () => {});
    </script>
</body>
</html>
