<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icon.svg') }}">
    @include('components.pwa')
    <title>@yield('title', __('shared.customer_portal'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300..700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>
        const saved = localStorage.getItem('theme');
        if (saved) document.documentElement.setAttribute('data-theme', saved);
    </script>
    @vite(['resources/css/app.css', 'resources/css/app-main.css'])
</head>
<body>
<div class="app">
    <header class="topbar">
        <button class="icon-btn mobile-nav-toggle" type="button" aria-label="{{ __('Navigation') }}" aria-expanded="false" aria-controls="main-navigation" onclick="toggleMobileNavigation()">
            <i data-lucide="menu" width="20" height="20"></i>
        </button>
        <a class="topbar-logo" href="{{ route('customer.dashboard') }}">
            <span class="topbar-logo-text">{{ __('shared.customer_portal') }}</span>
        </a>
        <div class="topbar-right">
            <button class="icon-btn topbar-theme" onclick="toggleTheme()" aria-label="{{ __('shared.theme_switch') }}">
                <i data-lucide="sun" width="18" height="18"></i>
            </button>
            @if(auth('customer')->check())
            <div class="topbar-account" style="display:flex;align-items:center;gap:var(--space-3);margin-left:var(--space-3);padding-left:var(--space-3);border-left:1px solid var(--color-border)">
                <span style="font-size:var(--text-sm);color:var(--color-text-muted)">{{ auth('customer')->user()->name ?? auth('customer')->user()->email }}</span>
                <form method="POST" action="{{ route('customer.logout') }}">
                    @csrf
                    <button type="submit" class="icon-btn" aria-label="{{ __('shared.logout') }}">
                        <i data-lucide="log-out" width="18" height="18"></i>
                    </button>
                </form>
            </div>
            @endif
        </div>
    </header>

    <div class="main">
        <button class="sidebar-backdrop" type="button" aria-label="Navigation schliessen" onclick="toggleMobileNavigation(false)"></button>
        <aside class="sidebar" id="main-navigation">
            <div class="sidebar-section">
                <div class="sidebar-section-label">{{ __('shared.my_account') }}</div>
                <a href="{{ route('customer.dashboard') }}" class="nav-item {{ request()->routeIs('customer.dashboard') ? 'active' : '' }}">
                    <i data-lucide="layout-dashboard" width="16" height="16"></i> {{ __('shared.dashboard') }}
                </a>
                <a href="{{ route('customer.support.index') }}" class="nav-item {{ request()->routeIs('customer.support*') ? 'active' : '' }}">
                    <i data-lucide="headphones" width="16" height="16"></i> {{ __('shared.tickets') }}
                </a>
                <a href="{{ route('customer.knowledge-base.index') }}" class="nav-item {{ request()->routeIs('customer.knowledge-base*') ? 'active' : '' }}">
                    <i data-lucide="book-open" width="16" height="16"></i> Wissensdatenbank
                </a>
                <a href="{{ route('customer.invoices.index') }}" class="nav-item {{ request()->routeIs('customer.invoices*') ? 'active' : '' }}">
                    <i data-lucide="receipt-text" width="16" height="16"></i> {{ __('shared.invoices') }}
                </a>
                <a href="{{ route('customer.offers.index') }}" class="nav-item {{ request()->routeIs('customer.offers*') ? 'active' : '' }}">
                    <i data-lucide="file-check-2" width="16" height="16"></i> Angebote
                </a>
            </div>
            <div class="sidebar-divider"></div>
            <div class="sidebar-section">
                <div class="sidebar-section-label">{{ __('shared.settings') }}</div>
                <a href="{{ route('customer.profile.edit') }}" class="nav-item {{ request()->routeIs('customer.profile*') ? 'active' : '' }}">
                    <i data-lucide="user" width="16" height="16"></i> {{ __('shared.my_profile') }}
                </a>
            </div>
        </aside>

        <main class="content">
            @if(session('success'))
                <div class="alert alert-success">
                    <i data-lucide="check-circle" width="18" height="18" class="alert-icon"></i>
                    <div><div class="alert-title">{{ __('shared.success') }}</div><div class="alert-text">{{ session('success') }}</div></div>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-error">
                    <i data-lucide="alert-triangle" width="18" height="18" class="alert-icon"></i>
                    <div><div class="alert-title">{{ __('shared.error') }}</div><div class="alert-text">{{ session('error') }}</div></div>
                </div>
            @endif

            @yield('content')
        </main>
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
function toggleMobileNavigation(forceOpen) {
    const app = document.querySelector('.app');
    const button = document.querySelector('.mobile-nav-toggle');
    const isOpen = typeof forceOpen === 'boolean' ? forceOpen : !app.classList.contains('sidebar-open');
    app.classList.toggle('sidebar-open', isOpen);
    button.setAttribute('aria-expanded', String(isOpen));
}
document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
    document.querySelectorAll('#main-navigation a').forEach(link => link.addEventListener('click', () => toggleMobileNavigation(false)));
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') toggleMobileNavigation(false);
});
</script>
@yield('scripts')
</body>
</html>
