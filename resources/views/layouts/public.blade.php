<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icon.svg') }}">
    @include('components.pwa')
    <title>@yield('title', __('shared.support'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300..700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>
        const saved = localStorage.getItem('theme');
        if (saved) document.documentElement.setAttribute('data-theme', saved);
    </script>
    @vite(['resources/css/app.css', 'resources/css/app-main.css', 'resources/js/app.js'])
    <style>
        .public-layout{min-height:100dvh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:var(--space-8);background:var(--color-bg)}
        .public-card{width:100%;max-width:720px}
        .public-header{text-align:center;margin-bottom:var(--space-6)}
        .public-logo{display:inline-flex;align-items:center;gap:var(--space-3);text-decoration:none;color:var(--color-text);margin-bottom:var(--space-4)}
        .public-logo svg{color:var(--color-primary)}
        .public-logo-text{font-size:var(--text-lg);font-weight:700;letter-spacing:-.02em}
    </style>
</head>
<body>
<div class="public-layout">
    <div class="public-card">
        <div class="public-header">
            <a href="{{ route('home') }}" class="public-logo">
                <span class="public-logo-text">Valola</span>
            </a>
        </div>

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
    </div>
</div>
<script>document.addEventListener('DOMContentLoaded', () => lucide.createIcons());</script>
</body>
</html>
