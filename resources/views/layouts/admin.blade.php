<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icon.svg') }}">
    @include('components.pwa')
    <title>@yield('title', __('shared.admin_panel') . ' - Valola')</title>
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
        <a class="topbar-logo" href="{{ route('admin.dashboard') }}">
            <span class="topbar-logo-text">{{ __('shared.admin_panel') }}</span>
            <span class="topbar-logo-badge" style="background:var(--color-error);color:#fff">{{ __('shared.superadmin') }}</span>
        </a>
        <div class="topbar-right">
            <a href="{{ route('dashboard') }}" class="btn btn-sm btn-secondary topbar-back" style="margin-right:var(--space-2)">
                <i data-lucide="arrow-left" width="14" height="14"></i> {{ __('shared.back_to_dashboard') }}
            </a>
            <button class="icon-btn topbar-theme" onclick="toggleTheme()" aria-label="{{ __('shared.theme_switch') }}">
                <i data-lucide="sun" width="18" height="18"></i>
            </button>
            @if(config('webpush.public_key'))
            <button class="icon-btn topbar-push" type="button" data-enable-push onclick="enablePushNotifications()" aria-label="Push-Benachrichtigungen aktivieren" title="Push-Benachrichtigungen aktivieren">
                <i data-lucide="bell-ring" width="18" height="18"></i>
            </button>
            @endif
            @auth
            <form method="POST" action="{{ route('logout') }}" style="display:flex;align-items:center;">
                @csrf
                <button type="submit" class="icon-btn" aria-label="{{ __('shared.logout') }}">
                    <i data-lucide="log-out" width="18" height="18"></i>
                </button>
            </form>
            @endauth
        </div>
    </header>

    <div class="main">
        <button class="sidebar-backdrop" type="button" aria-label="Navigation schliessen" onclick="toggleMobileNavigation(false)"></button>
        <aside class="sidebar" id="main-navigation">
            <div class="sidebar-section">
                <div class="sidebar-section-label">{{ __('shared.administration') }}</div>
                <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i data-lucide="layout-dashboard" width="16" height="16"></i> {{ __('shared.dashboard') }}
                </a>
                <a href="{{ route('admin.users.index') }}" class="nav-item {{ request()->routeIs('admin.users*') ? 'active' : '' }}">
                    <i data-lucide="users" width="16" height="16"></i> {{ __('shared.users') }}
                </a>
                <a href="{{ route('admin.tenants.index') }}" class="nav-item {{ request()->routeIs('admin.tenants*') ? 'active' : '' }}">
                    <i data-lucide="building-2" width="16" height="16"></i> {{ __('shared.companies') }}
                </a>
            </div>
            <div class="sidebar-divider"></div>
            <div class="sidebar-section">
                <div class="sidebar-section-label">{{ __('shared.system') }}</div>
                <a href="{{ route('admin.system') }}" class="nav-item {{ request()->routeIs('admin.system') ? 'active' : '' }}">
                    <i data-lucide="server" width="16" height="16"></i> {{ __('shared.system_info') }}
                </a>
                <a href="{{ route('admin.cron-jobs.index') }}" class="nav-item {{ request()->routeIs('admin.cron-jobs.*') ? 'active' : '' }}">
                    <i data-lucide="clock-3" width="16" height="16"></i> Cronjobs
                </a>
                <a href="{{ route('admin.system.email-oauth.edit') }}" class="nav-item {{ request()->routeIs('admin.system.email-oauth.*') ? 'active' : '' }}">
                    <i data-lucide="key-round" width="16" height="16"></i> E-Mail OAuth
                </a>
                <a href="{{ route('admin.backups.index') }}" class="nav-item {{ request()->routeIs('admin.backups*') ? 'active' : '' }}">
                    <i data-lucide="database-backup" width="16" height="16"></i> {{ __('shared.backup') }}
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
function formatLocalTimes() {
    const formatter = new Intl.DateTimeFormat('{{ app()->getLocale() }}', { dateStyle: 'medium', timeStyle: 'short' });

    document.querySelectorAll('time[data-local-time]').forEach(time => {
        const date = new Date(time.dateTime);
        if (!Number.isNaN(date.getTime())) {
            time.textContent = formatter.format(date);
            time.title = `${formatter.format(date)} (${Intl.DateTimeFormat().resolvedOptions().timeZone})`;
        }
    });
}
document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
    formatLocalTimes();
    document.querySelectorAll('#main-navigation a').forEach(link => link.addEventListener('click', () => toggleMobileNavigation(false)));
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') toggleMobileNavigation(false);
});
</script>
@yield('scripts')
</body>
</html>
