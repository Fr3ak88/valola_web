@php
    $settingsModules = auth()->user()->enabledModules();
@endphp

<div class="page-header">
    <div class="page-title">{{ __('settings.title') }}</div>
    <div class="page-subtitle">{{ __('settings.subtitle') }}</div>
</div>

<style>
    .settings-tabs { display:flex; gap:var(--space-1); margin-bottom:var(--space-6); border-bottom:1px solid var(--color-border); overflow-x:auto; }
    .settings-tab { display:flex; align-items:center; gap:var(--space-2); flex:0 0 auto; padding:var(--space-3) var(--space-4); border-bottom:2px solid transparent; color:var(--color-text-muted); font-size:var(--text-sm); font-weight:500; text-decoration:none; }
    .settings-tab:hover { color:var(--color-text); }
    .settings-tab.active { border-bottom-color:var(--color-primary); color:var(--color-primary); }
</style>

<nav class="settings-tabs" aria-label="{{ __('settings.title') }}">
        <a href="{{ route('email-settings.edit') }}" class="settings-tab {{ $activeSettingsTab === 'email' ? 'active' : '' }}"><i data-lucide="mail" width="14" height="14"></i> {{ __('settings.email') }}</a>
        <a href="{{ route('buchhaltung-settings.edit') }}" class="settings-tab {{ $activeSettingsTab === 'buchhaltung' ? 'active' : '' }}"><i data-lucide="calculator" width="14" height="14"></i> Buchhaltung</a>
        <a href="{{ route('template-settings.edit') }}" class="settings-tab {{ $activeSettingsTab === 'templates' ? 'active' : '' }}"><i data-lucide="layout-template" width="14" height="14"></i> Druckvorlagen</a>
        @if(in_array('email', $settingsModules))
            <a href="{{ route('email-client-settings.edit') }}" class="settings-tab {{ $activeSettingsTab === 'email-client' ? 'active' : '' }}"><i data-lucide="inbox" width="14" height="14"></i> eMail Client</a>
        @endif
        @if(in_array('import_export', $settingsModules))
            <a href="{{ route('import-export.index') }}" class="settings-tab {{ $activeSettingsTab === 'import-export' ? 'active' : '' }}"><i data-lucide="arrow-left-right" width="14" height="14"></i> Import/Export</a>
        @endif
        @if(in_array('support', $settingsModules))
            <a href="{{ route('support-email-settings.edit') }}" class="settings-tab {{ $activeSettingsTab === 'support-email' ? 'active' : '' }}"><i data-lucide="inbox" width="14" height="14"></i> Support-E-Mail</a>
        @endif
</nav>
