<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icon.svg') }}">
    @include('components.pwa')
    <title>@yield('title', 'Valola')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300..700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
    <script>
        const saved = localStorage.getItem('theme');
        if (saved) document.documentElement.setAttribute('data-theme', saved);
    </script>
    @vite(['resources/css/app.css', 'resources/css/app-main.css', 'resources/js/app.js'])
    <style>
        .stats-row{grid-template-columns:repeat(auto-fit,minmax(180px,1fr))}.notification-menu{position:relative}.notification-badge{position:absolute;top:1px;right:1px;min-width:15px;height:15px;padding:0 3px;border:2px solid var(--color-surface);border-radius:var(--radius-full);background:var(--color-error);color:#fff;font-size:9px;font-family:var(--font-mono);font-weight:600;line-height:11px;text-align:center}.notification-popover{position:absolute;z-index:110;top:calc(100% + var(--space-3));right:0;width:min(22rem,calc(100vw - var(--space-8)));padding:var(--space-2);border:1px solid var(--color-border);border-radius:var(--radius-xl);background:var(--color-surface);box-shadow:var(--shadow-lg)}.notification-popover[hidden]{display:none}.notification-header{display:flex;align-items:center;justify-content:space-between;padding:var(--space-2) var(--space-3);font-size:var(--text-sm);font-weight:600}.notification-read-all{padding:var(--space-1) 0;color:var(--color-primary);font-size:var(--text-xs);font-weight:500}.notification-item{display:flex;align-items:flex-start;gap:var(--space-3);width:100%;padding:var(--space-3);border:0;border-radius:var(--radius-md);background:transparent;color:var(--color-text);text-align:left}.notification-item:hover{background:var(--color-surface-dynamic)}.notification-item-icon{display:grid;place-items:center;width:28px;height:28px;flex:0 0 auto;border-radius:var(--radius-full);background:var(--color-primary-highlight);color:var(--color-primary)}.notification-item-title{font-size:var(--text-xs);font-weight:600}.notification-item-message{margin-top:1px;color:var(--color-text-muted);font-size:var(--text-xs);line-height:1.4}.notification-empty{padding:var(--space-6) var(--space-3);color:var(--color-text-muted);font-size:var(--text-sm);text-align:center}
    </style>
</head>
<body>
<div class="app">
    <header class="topbar">
        <button class="icon-btn mobile-nav-toggle" type="button" aria-label="{{ __('Navigation') }}" aria-expanded="false" aria-controls="main-navigation" onclick="toggleMobileNavigation()">
            <i data-lucide="menu" width="20" height="20"></i>
        </button>
        <a class="topbar-logo" href="{{ route('dashboard') }}">
            <span class="topbar-logo-text">Valola</span>
        </a>
        <div class="topbar-right">
            <button class="icon-btn topbar-theme" onclick="toggleTheme()" aria-label="{{ __('Switch theme') }}">
                <i data-lucide="sun" width="18" height="18"></i>
            </button>
            @if(config('webpush.public_key'))
            <button class="icon-btn topbar-push" type="button" data-enable-push onclick="enablePushNotifications()" aria-label="Push-Benachrichtigungen aktivieren" title="Push-Benachrichtigungen aktivieren">
                <i data-lucide="bell-ring" width="18" height="18"></i>
            </button>
            @endif
            <form class="topbar-locale" method="POST" action="{{ route('locale.update') }}">
                @csrf
                <select name="locale" class="inp" aria-label="{{ __('Language') }}" onchange="this.form.submit()" style="width:4.25rem;padding:var(--space-2);font-size:var(--text-xs);font-weight:600">
                    <option value="de" @selected(app()->getLocale() === 'de')>DE</option>
                    <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
                </select>
            </form>
            @php
                $headerNotifications = auth()->user()->notifications()
                    ->latest()
                    ->get()
                    ->filter(fn ($notification) => auth()->user()->isSuperadmin()
                        || ($notification->data['tenant_id'] ?? null) === auth()->user()->tenant_id)
                    ->take(8);
                $unreadNotificationCount = $headerNotifications->whereNull('read_at')->count();
            @endphp
            <div class="notification-menu">
                    <button class="icon-btn" type="button" onclick="toggleNotifications()" aria-label="{{ __('Notifications') }}" aria-expanded="false" aria-controls="notification-popover">
                    <i data-lucide="bell" width="18" height="18"></i>
                    @if($unreadNotificationCount)
                        <span class="notification-badge" data-count="{{ $unreadNotificationCount }}">{{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}</span>
                    @endif
                </button>
                <div class="notification-popover" id="notification-popover" hidden>
                    <div class="notification-header">
                        <span>{{ __('Notifications') }}</span>
                        @if($unreadNotificationCount)
                            <form method="POST" action="{{ route('notifications.read-all') }}">
                                @csrf
                                <button class="notification-read-all" type="submit">{{ __('Mark all as read') }}</button>
                            </form>
                        @endif
                    </div>
                    @forelse($headerNotifications as $notification)
                        <div data-notification-row style="display:flex;align-items:center;gap:var(--space-1)">
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}" style="flex:1">
                                @csrf
                                <button class="notification-item" type="submit">
                                    <span class="notification-item-icon"><i data-lucide="message-square" width="14" height="14"></i></span>
                                    <span><span class="notification-item-title">{{ $notification->data['title'] }}</span><span class="notification-item-message">{{ $notification->data['message'] }}</span></span>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('notifications.destroy', $notification->id) }}" data-notification-delete>
                                @csrf
                                @method('DELETE')
                                <button class="icon-btn" type="submit" data-unread="{{ $notification->read_at ? 'false' : 'true' }}" aria-label="{{ __('Remove notification') }}" title="{{ __('Remove') }}"><i data-lucide="x" width="14" height="14"></i></button>
                            </form>
                        </div>
                    @empty
                        <div class="notification-empty">{{ __('No notifications') }}</div>
                    @endforelse
                </div>
            </div>
            @auth
            <form method="POST" action="{{ route('logout') }}" style="display:flex;align-items:center;">
                @csrf
                <button type="submit" class="icon-btn" aria-label="{{ __('Logout') }}">
                    <i data-lucide="log-out" width="18" height="18"></i>
                </button>
            </form>
            @endauth
        </div>
    </header>

    <div class="main">
        <button class="sidebar-backdrop" type="button" aria-label="{{ __('Close') }}" onclick="toggleMobileNavigation(false)"></button>
        <aside class="sidebar" id="main-navigation">
            @php
                $user = auth()->user();
                $tenant = $user->tenant;
                $modules = $user->enabledModules();
            @endphp

            <div class="sidebar-section">
                <div class="sidebar-section-label">{{ __('Navigation') }}</div>
                <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i data-lucide="layout-dashboard" width="16" height="16"></i> {{ __('Dashboard') }}
                </a>

                @if(in_array('customers', $modules))
                <a href="{{ route('customers.index') }}" class="nav-item {{ request()->routeIs('customers*') ? 'active' : '' }}">
                    <i data-lucide="users" width="16" height="16"></i> {{ __('Customers') }}
                </a>
                @endif

                @if(in_array('documents', $modules))
                <a href="{{ route('documents.index') }}" class="nav-item {{ request()->routeIs('documents*') ? 'active' : '' }}">
                    <i data-lucide="folder-open" width="16" height="16"></i> Dokumente
                </a>
                @endif

                @if(in_array('otl', $modules))
                <a href="{{ route('otl.encrypted.index') }}" class="nav-item {{ request()->routeIs('otl.encrypted.*') ? 'active' : '' }}">
                    <i data-lucide="key-round" width="16" height="16"></i> OneTimeLink
                </a>
                @endif

                @if(in_array('products', $modules))
                <a href="{{ route('produkte.index') }}" class="nav-item {{ request()->routeIs('produkte*') ? 'active' : '' }}">
                    <i data-lucide="tag" width="16" height="16"></i> {{ __('Products') }}
                </a>
                @endif

                @if(in_array('offers', $modules))
                <a href="{{ route('angebote.index') }}" class="nav-item {{ request()->routeIs('angebote*') ? 'active' : '' }}">
                    <i data-lucide="file-check-2" width="16" height="16"></i> Angebote
                </a>
                @endif
                @if(in_array('invoices', $modules))
                <a href="{{ route('auftraege.index') }}" class="nav-item {{ request()->routeIs('auftraege*') ? 'active' : '' }}">
                    <i data-lucide="repeat" width="16" height="16"></i> {{ __('Orders') }}
                </a>
                <a href="{{ route('rechnungen.index') }}" class="nav-item {{ request()->routeIs('rechnungen*') ? 'active' : '' }}">
                    <i data-lucide="file-text" width="16" height="16"></i> {{ __('Invoices') }}
                </a>
                @endif

                @if(in_array('support', $modules))
                <a href="{{ route('support.index') }}" class="nav-item {{ request()->routeIs('support*') ? 'active' : '' }}">
                    <i data-lucide="headphones" width="16" height="16"></i> {{ __('Support') }}
                </a>
                <a href="{{ route('knowledge-base.index') }}" class="nav-item {{ request()->routeIs('knowledge-base*') ? 'active' : '' }}">
                    <i data-lucide="book-open" width="16" height="16"></i> Wissensdatenbank
                </a>
                @endif

                @if(in_array('email', $modules))
                <a href="{{ route('email.index') }}" class="nav-item {{ request()->routeIs('email.*') ? 'active' : '' }}">
                    <i data-lucide="mail" width="16" height="16"></i> {{ __('eMail Client') }}
                </a>
                @endif

                @if(in_array('projectplannung', $modules))
                <a href="{{ route('projectplannung.projects.index') }}" class="nav-item {{ request()->routeIs('projectplannung.*') ? 'active' : '' }}">
                    <i data-lucide="folder-kanban" width="16" height="16"></i> {{ __('Project planning') }}
                </a>
                @endif

                @if(in_array('time_tracking', $modules))
                <a href="{{ route('zeiterfassung.index') }}" class="nav-item {{ request()->routeIs('zeiterfassung.*') ? 'active' : '' }}">
                    <i data-lucide="clock-3" width="16" height="16"></i> {{ __('Time tracking') }}
                </a>
                @endif

                @if(in_array('maintenance', $modules))
                <a href="{{ route('maintenance.index') }}" class="nav-item {{ request()->routeIs('maintenance.*') ? 'active' : '' }}">
                    <i data-lucide="wrench" width="16" height="16"></i> {{ __('maintenance.title') }}
                </a>
                @endif

                @if(in_array('field_service', $modules))
                <a href="{{ route('field-service.index') }}" class="nav-item {{ request()->routeIs('field-service.*') ? 'active' : '' }}">
                    <i data-lucide="briefcase-business" width="16" height="16"></i> {{ __('field_service.title') }}
                </a>
                @endif
            </div>
            <div class="sidebar-divider"></div>
            <div class="sidebar-section" style="margin-top:auto">
                <div class="sidebar-section-label">{{ __('Account') }}</div>
                <a href="{{ route('profile.edit') }}" class="nav-item {{ request()->routeIs('profile*') ? 'active' : '' }}">
                    <i data-lucide="user" width="16" height="16"></i> {{ __('My profile') }}
                </a>

                @if($user->canManageUsers())
                <a href="{{ route('firmenadmin.users.index') }}" class="nav-item {{ request()->routeIs('firmenadmin.*') ? 'active' : '' }}">
                    <i data-lucide="users" width="16" height="16"></i> {{ __('Manage team') }}
                </a>
                @endif

                @php
                    $settingsActive = request()->routeIs('wms.sync*') || request()->routeIs('email-settings*') || request()->routeIs('email-client-settings*') || request()->routeIs('support-email-settings*') || request()->routeIs('buchhaltung-settings*') || request()->routeIs('firmenadmin.modules.*');
                @endphp
                <div class="nav-group {{ $settingsActive ? 'open' : '' }}" id="navSettings">
                    <button class="nav-group-toggle" onclick="document.getElementById('navSettings').classList.toggle('open')">
                        <i data-lucide="settings" width="16" height="16"></i> {{ __('Settings') }}
                        <svg class="chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                    <div class="nav-group-children">
                        <a href="{{ route('email-settings.edit') }}" class="nav-item {{ request()->routeIs('email-settings*') || request()->routeIs('email-client-settings*') || request()->routeIs('support-email-settings*') || request()->routeIs('buchhaltung-settings*') || request()->routeIs('wms.sync*') ? 'active' : '' }}">
                            <i data-lucide="sliders-horizontal" width="14" height="14"></i> {{ __('General settings') }}
                        </a>
                        @if($user->canManageUsers() && Route::has('firmenadmin.modules.edit'))
                        <a href="{{ route('firmenadmin.modules.edit') }}" class="nav-item {{ request()->routeIs('firmenadmin.modules.*') ? 'active' : '' }}">
                            <i data-lucide="puzzle" width="14" height="14"></i> {{ __('Manage modules') }}
                        </a>
                        @endif
                    </div>
                </div>
                @if($user->isSuperadmin())
                <a href="{{ route('admin.dashboard') }}" class="nav-item nav-item-admin {{ request()->routeIs('admin.*') ? 'active' : '' }}">
                    <i data-lucide="shield" width="16" height="16"></i> {{ __('Admin panel') }}
                </a>
                @endif
            </div>
        </aside>

        <main class="content">
            @if(session('success'))
                <div class="alert alert-success">
                    <i data-lucide="check-circle" width="18" height="18" class="alert-icon"></i>
                    <div><div class="alert-title">{{ __('Success') }}</div><div class="alert-text">{{ session('success') }}</div></div>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-error">
                    <i data-lucide="alert-triangle" width="18" height="18" class="alert-icon"></i>
                    <div><div class="alert-title">{{ __('Error') }}</div><div class="alert-text">{{ session('error') }}</div></div>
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
function toggleNotifications() {
    const popover = document.getElementById('notification-popover');
    const button = document.querySelector('[aria-controls="notification-popover"]');
    popover.hidden = !popover.hidden;
    button.setAttribute('aria-expanded', String(!popover.hidden));
}
function toggleMobileNavigation(forceOpen) {
    const app = document.querySelector('.app');
    const button = document.querySelector('.mobile-nav-toggle');
    const isOpen = typeof forceOpen === 'boolean' ? forceOpen : !app.classList.contains('sidebar-open');
    app.classList.toggle('sidebar-open', isOpen);
    button.setAttribute('aria-expanded', String(isOpen));
}
function formatLocalTimes() {
    const formatter = new Intl.DateTimeFormat('{{ app()->getLocale() === 'en' ? 'en-US' : 'de-DE' }}', { dateStyle: 'medium', timeStyle: 'short' });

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

    document.querySelectorAll('[data-notification-delete]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                });
                if (!response.ok) throw new Error('Notification deletion failed.');

                form.closest('[data-notification-row]').remove();
                if (button.dataset.unread === 'true') {
                    const badge = document.querySelector('.notification-badge');
                    const count = Number.parseInt(badge?.dataset.count, 10);
                    if (badge && Number.isFinite(count) && count <= 1) badge.remove();
                    else if (badge && Number.isFinite(count)) {
                        badge.dataset.count = String(count - 1);
                        badge.textContent = count - 1 > 9 ? '9+' : String(count - 1);
                    }
                }
                if (!document.querySelector('[data-notification-row]')) {
                    document.getElementById('notification-popover').insertAdjacentHTML('beforeend', '<div class="notification-empty">{{ __('No notifications') }}</div>');
                }
            } catch (error) {
                button.disabled = false;
            }
        });
    });
});
document.addEventListener('click', event => {
    const menu = document.querySelector('.notification-menu');
    if (menu && !menu.contains(event.target)) {
        document.getElementById('notification-popover').hidden = true;
        document.querySelector('[aria-controls="notification-popover"]').setAttribute('aria-expanded', 'false');
    }
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') toggleMobileNavigation(false);
});
document.querySelectorAll('#main-navigation a').forEach(link => {
    link.addEventListener('click', () => toggleMobileNavigation(false));
});
</script>
@stack('scripts')
@yield('scripts')
</body>
</html>
