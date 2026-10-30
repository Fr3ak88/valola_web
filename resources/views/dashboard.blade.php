@extends('layouts.app')

@section('title', __('dashboard.title'))

@section('content')
<div class="page-header">
    <div style="display:flex;align-items:center;justify-content:space-between;width:100%">
        <div>
            <div class="page-title">{{ __('dashboard.title') }}</div>
            <div class="page-subtitle">{{ __('dashboard.welcome_back') }}</div>
        </div>
        <div style="display:flex;gap:var(--space-2)">
            <button type="button" class="btn btn-secondary" onclick="openWidgetConfig()">
                <i data-lucide="settings" width="16" height="16"></i> {{ __('dashboard.customize') }}
            </button>
        </div>
    </div>
</div>

<div id="dashboard-widgets" style="display:flex;flex-direction:column;gap:var(--space-8)">
    @foreach($activeWidgets as $widget)
        @if($widget === 'support_tickets' && isset($widgetData['support_tickets']))
        <div class="dashboard-widget" data-widget="support_tickets">
            <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-4)">
                <i data-lucide="headphones" width="18" height="18" style="color:var(--color-primary)"></i>
                <h2 style="font-size:var(--text-lg);font-weight:600">{{ __('dashboard.widgets.support_tickets') }}</h2>
                <a href="{{ route('support.index') }}" class="btn btn-secondary btn-sm" style="margin-left:auto">
                    <i data-lucide="arrow-right" width="14" height="14"></i> {{ __('dashboard.view_all') }}
                </a>
            </div>
            <div class="stats-row" style="margin-bottom:0">
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.total') }}</div>
                    <div class="stat-value primary">{{ $widgetData['support_tickets']['total'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.all_tickets') }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.open') }}</div>
                    <div class="stat-value warning">{{ $widgetData['support_tickets']['open'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.awaiting_response') }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.in_progress') }}</div>
                    <div class="stat-value">{{ $widgetData['support_tickets']['in_progress'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.actively_processed') }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.closed') }}</div>
                    <div class="stat-value success">{{ $widgetData['support_tickets']['closed'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.completed') }}</div>
                </div>
            </div>
        </div>
        @endif

        @if($widget === 'projects' && isset($widgetData['projects']))
        <div class="dashboard-widget" data-widget="projects">
            <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-4)">
                <i data-lucide="folder-kanban" width="18" height="18" style="color:var(--color-primary)"></i>
                <h2 style="font-size:var(--text-lg);font-weight:600">{{ __('dashboard.widgets.projects') }}</h2>
                <a href="{{ route('projectplannung.projects.index') }}" class="btn btn-secondary btn-sm" style="margin-left:auto"><i data-lucide="arrow-right" width="14" height="14"></i> {{ __('dashboard.view_all') }}</a>
            </div>
            <div class="stats-row" style="margin-bottom:0">
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.total') }}</div><div class="stat-value primary">{{ $widgetData['projects']['total'] }}</div><div class="stat-sub">{{ __('dashboard.all_projects') }}</div></div>
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.planned') }}</div><div class="stat-value">{{ $widgetData['projects']['planned'] }}</div><div class="stat-sub">{{ __('dashboard.not_started') }}</div></div>
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.active') }}</div><div class="stat-value success">{{ $widgetData['projects']['active'] }}</div><div class="stat-sub">{{ __('dashboard.in_progress') }}</div></div>
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.high_priority') }}</div><div class="stat-value warning">{{ $widgetData['projects']['high_priority'] }}</div><div class="stat-sub">{{ __('dashboard.very_important') }}</div></div>
            </div>
        </div>
        @endif

        @if($widget === 'time_tracking' && isset($widgetData['time_tracking']))
        @php
            $todayMinutes = $widgetData['time_tracking']['today_minutes'];
            $monthMinutes = $widgetData['time_tracking']['month_minutes'];
        @endphp
        <div class="dashboard-widget" data-widget="time_tracking">
            <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-4)">
                <i data-lucide="clock-3" width="18" height="18" style="color:var(--color-primary)"></i>
                <h2 style="font-size:var(--text-lg);font-weight:600">{{ __('dashboard.widgets.time_tracking') }}</h2>
                <a href="{{ route('zeiterfassung.index') }}" class="btn btn-secondary btn-sm" style="margin-left:auto"><i data-lucide="arrow-right" width="14" height="14"></i> {{ __('dashboard.view_all') }}</a>
            </div>
            <div class="stats-row" style="margin-bottom:0">
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.today') }}</div><div class="stat-value primary">{{ intdiv($todayMinutes, 60) }}:{{ str_pad((string) ($todayMinutes % 60), 2, '0', STR_PAD_LEFT) }}</div><div class="stat-sub">{{ __('dashboard.hours_recorded') }}</div></div>
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.this_month') }}</div><div class="stat-value success">{{ intdiv($monthMinutes, 60) }}:{{ str_pad((string) ($monthMinutes % 60), 2, '0', STR_PAD_LEFT) }}</div><div class="stat-sub">{{ __('dashboard.hours_recorded') }}</div></div>
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.entries') }}</div><div class="stat-value">{{ $widgetData['time_tracking']['entries'] }}</div><div class="stat-sub">{{ __('dashboard.total') }}</div></div>
            </div>
        </div>
        @endif

        @if($widget === 'maintenance' && isset($widgetData['maintenance']))
        <div class="dashboard-widget" data-widget="maintenance">
            <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-4)">
                <i data-lucide="wrench" width="18" height="18" style="color:var(--color-primary)"></i>
                <h2 style="font-size:var(--text-lg);font-weight:600">{{ __('dashboard.widgets.maintenance') }}</h2>
                <a href="{{ route('maintenance.index') }}" class="btn btn-secondary btn-sm" style="margin-left:auto"><i data-lucide="arrow-right" width="14" height="14"></i> {{ __('dashboard.view_all') }}</a>
            </div>
            <div class="stats-row" style="margin-bottom:0">
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.open') }}</div><div class="stat-value primary">{{ $widgetData['maintenance']['open'] }}</div><div class="stat-sub">{{ __('dashboard.planned') }}</div></div>
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.in_progress') }}</div><div class="stat-value success">{{ $widgetData['maintenance']['in_progress'] }}</div><div class="stat-sub">{{ __('dashboard.active') }}</div></div>
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.overdue') }}</div><div class="stat-value error">{{ $widgetData['maintenance']['overdue'] }}</div><div class="stat-sub">{{ __('dashboard.reminder_required') }}</div></div>
            </div>
        </div>
        @endif

        @if($widget === 'field_service' && isset($widgetData['field_service']))
        <div class="dashboard-widget" data-widget="field_service">
            <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-4)">
                <i data-lucide="briefcase-business" width="18" height="18" style="color:var(--color-primary)"></i>
                <h2 style="font-size:var(--text-lg);font-weight:600">{{ __('dashboard.widgets.field_service') }}</h2>
                <a href="{{ route('field-service.index') }}" class="btn btn-secondary btn-sm" style="margin-left:auto"><i data-lucide="arrow-right" width="14" height="14"></i> {{ __('dashboard.view_all') }}</a>
            </div>
            <div class="stats-row" style="margin-bottom:0">
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.planned') }}</div><div class="stat-value primary">{{ $widgetData['field_service']['planned'] }}</div></div>
                <div class="stat-card"><div class="stat-label">{{ __('field_service.on_site') }}</div><div class="stat-value success">{{ $widgetData['field_service']['on_site'] }}</div></div>
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.today') }}</div><div class="stat-value">{{ $widgetData['field_service']['today'] }}</div></div>
            </div>
        </div>
        @endif

        @if($widget === 'offers' && isset($widgetData['offers']))
        <div class="dashboard-widget" data-widget="offers">
            <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-4)">
                <i data-lucide="file-check-2" width="18" height="18" style="color:var(--color-primary)"></i>
                <h2 style="font-size:var(--text-lg);font-weight:600">{{ __('dashboard.widgets.offers') }}</h2>
                <a href="{{ route('angebote.index') }}" class="btn btn-secondary btn-sm" style="margin-left:auto"><i data-lucide="arrow-right" width="14" height="14"></i> {{ __('dashboard.view_all') }}</a>
            </div>
            <div class="stats-row" style="margin-bottom:0">
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.draft') }}</div><div class="stat-value primary">{{ $widgetData['offers']['draft'] }}</div></div>
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.sent') }}</div><div class="stat-value warning">{{ $widgetData['offers']['sent'] }}</div></div>
                <div class="stat-card"><div class="stat-label">{{ __('dashboard.awaiting_response') }}</div><div class="stat-value">{{ $widgetData['offers']['pending'] }}</div></div>
            </div>
        </div>
        @endif

        @if($widget === 'recent_users' && isset($widgetData['recent_users']))
        <div class="dashboard-widget card" data-widget="recent_users">
            <div class="card-title">
                <i data-lucide="activity" width="16" height="16"></i> {{ __('dashboard.widgets.recent_users') }}
            </div>
            @if($widgetData['recent_users']->isEmpty())
                <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
                    {{ __('dashboard.no_user_activity') }}
                </div>
            @else
                <table class="article-table">
                    <thead>
                        <tr>
                            <th>{{ __('dashboard.name') }}</th>
                            <th>{{ __('dashboard.email') }}</th>
                            <th>{{ __('dashboard.last_online') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($widgetData['recent_users'] as $u)
                        <tr>
                            <td><b>{{ $u->name }}</b></td>
                            <td class="article-sku">{{ $u->email }}</td>
                            <td class="article-sku">{{ $u->last_seen_at->format('d.m.Y H:i') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
        @endif

        @if($widget === 'kunden' && isset($widgetData['kunden']))
        <div class="dashboard-widget" data-widget="kunden">
            <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-4)">
                <i data-lucide="users" width="18" height="18" style="color:var(--color-primary)"></i>
                <h2 style="font-size:var(--text-lg);font-weight:600">{{ __('dashboard.widgets.customers') }}</h2>
                <a href="{{ route('customers.index') }}" class="btn btn-secondary btn-sm" style="margin-left:auto">
                    <i data-lucide="arrow-right" width="14" height="14"></i> {{ __('dashboard.view_all') }}
                </a>
            </div>
            <div class="stats-row" style="margin-bottom:0">
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.total') }}</div>
                    <div class="stat-value primary">{{ $widgetData['kunden']['total'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.registered_customers') }}</div>
                </div>
            </div>
        </div>
        @endif

        @if($widget === 'produkte' && isset($widgetData['produkte']))
        <div class="dashboard-widget" data-widget="produkte">
            <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-4)">
                <i data-lucide="tag" width="18" height="18" style="color:var(--color-primary)"></i>
                <h2 style="font-size:var(--text-lg);font-weight:600">{{ __('dashboard.widgets.products') }}</h2>
                <a href="{{ route('produkte.index') }}" class="btn btn-secondary btn-sm" style="margin-left:auto">
                    <i data-lucide="arrow-right" width="14" height="14"></i> {{ __('dashboard.view_all') }}
                </a>
            </div>
            <div class="stats-row" style="margin-bottom:0">
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.total') }}</div>
                    <div class="stat-value primary">{{ $widgetData['produkte']['total'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.registered_products') }}</div>
                </div>
            </div>
        </div>
        @endif

        @if($widget === 'auftraege' && isset($widgetData['auftraege']))
        <div class="dashboard-widget" data-widget="auftraege">
            <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-4)">
                <i data-lucide="repeat" width="18" height="18" style="color:var(--color-primary)"></i>
                <h2 style="font-size:var(--text-lg);font-weight:600">{{ __('dashboard.widgets.orders') }}</h2>
                <a href="{{ route('auftraege.index') }}" class="btn btn-secondary btn-sm" style="margin-left:auto">
                    <i data-lucide="arrow-right" width="14" height="14"></i> {{ __('dashboard.view_all') }}
                </a>
            </div>
            <div class="stats-row" style="margin-bottom:0">
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.total') }}</div>
                    <div class="stat-value primary">{{ $widgetData['auftraege']['total'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.all_orders') }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.active') }}</div>
                    <div class="stat-value success">{{ $widgetData['auftraege']['aktiv'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.ongoing_orders') }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.paused') }}</div>
                    <div class="stat-value">{{ $widgetData['auftraege']['pausiert'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.on_hold') }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.without_invoice') }}</div>
                    <div class="stat-value warning">{{ $widgetData['auftraege']['ohne_rechnung'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.not_yet_invoiced') }}</div>
                </div>
            </div>
        </div>
        @endif

        @if($widget === 'rechnungen' && isset($widgetData['rechnungen']))
        <div class="dashboard-widget" data-widget="rechnungen">
            <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-4)">
                <i data-lucide="file-text" width="18" height="18" style="color:var(--color-primary)"></i>
                <h2 style="font-size:var(--text-lg);font-weight:600">{{ __('dashboard.widgets.invoices') }}</h2>
                <a href="{{ route('rechnungen.index') }}" class="btn btn-secondary btn-sm" style="margin-left:auto">
                    <i data-lucide="arrow-right" width="14" height="14"></i> {{ __('dashboard.view_all') }}
                </a>
            </div>
            <div class="stats-row" style="margin-bottom:0">
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.total') }}</div>
                    <div class="stat-value primary">{{ $widgetData['rechnungen']['total'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.all_invoices') }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.draft') }}</div>
                    <div class="stat-value">{{ $widgetData['rechnungen']['draft'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.not_yet_sent') }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.sent') }}</div>
                    <div class="stat-value warning">{{ $widgetData['rechnungen']['versendet'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.awaiting_payment') }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.paid') }}</div>
                    <div class="stat-value success">{{ $widgetData['rechnungen']['bezahlt'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.completed') }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">{{ __('dashboard.overdue') }}</div>
                    <div class="stat-value error">{{ $widgetData['rechnungen']['ueberfaellig'] }}</div>
                    <div class="stat-sub">{{ __('dashboard.reminder_required') }}</div>
                </div>
            </div>
        </div>
        @endif

    @endforeach
</div>

@if(!empty($activeWidgets) && count($activeWidgets) > 0)
<script>
document.addEventListener('DOMContentLoaded', function() {
    var container = document.getElementById('dashboard-widgets');
    if (!container || typeof Sortable === 'undefined') return;

    Sortable.create(container, {
        animation: 150,
        ghostClass: 'sortable-ghost',
        dragClass: 'sortable-drag',
        handle: '.dashboard-widget',
        onEnd: function() {
            var widgets = [];
            container.querySelectorAll('.dashboard-widget').forEach(function(el) {
                widgets.push(el.dataset.widget);
            });
            fetch('{{ route("dashboard.widgets") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ widgets: widgets }),
            });
        }
    });
});
</script>
@endif

<div id="widget-config-modal" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,0.5);display:none;align-items:center;justify-content:center">
    <div style="background:var(--color-surface);border-radius:12px;padding:var(--space-6);max-width:400px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,0.3)">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:var(--space-4)">
            <h3 style="font-size:var(--text-lg);font-weight:600;margin:0">{{ __('dashboard.customize') }}</h3>
            <button type="button" onclick="closeWidgetConfig()" style="background:none;border:none;cursor:pointer;color:var(--color-text-muted)">
                <i data-lucide="x" width="20" height="20"></i>
            </button>
        </div>
        <p style="color:var(--color-text-muted);font-size:var(--text-sm);margin-bottom:var(--space-4)">{{ __('dashboard.customize_description') }}</p>
        <div id="widget-toggle-list" style="display:flex;flex-direction:column;gap:var(--space-3)">
            @foreach($availableWidgets as $key => $config)
            <label style="display:flex;align-items:center;gap:var(--space-3);padding:var(--space-3);border-radius:8px;cursor:pointer;transition:background var(--transition)" class="widget-toggle-item" onmouseover="this.style.background='var(--color-surface-2)'" onmouseout="this.style.background='transparent'">
                <input type="checkbox" value="{{ $key }}" {{ in_array($key, $activeWidgets) ? 'checked' : '' }}
                    onchange="toggleWidget('{{ $key }}', this.checked)"
                    style="width:18px;height:18px;accent-color:var(--color-primary)">
                <i data-lucide="{{ $config['icon'] }}" width="16" height="16" style="color:var(--color-text-muted)"></i>
                <span style="font-weight:500">{{ $config['label'] }}</span>
            </label>
            @endforeach
        </div>
    </div>
</div>

<script>
function openWidgetConfig() {
    var modal = document.getElementById('widget-config-modal');
    modal.style.display = 'flex';
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function closeWidgetConfig() {
    document.getElementById('widget-config-modal').style.display = 'none';
}

document.getElementById('widget-config-modal').addEventListener('click', function(e) {
    if (e.target === this) closeWidgetConfig();
});

function toggleWidget(key, enabled) {
    var checkboxes = document.querySelectorAll('#widget-toggle-list input[type="checkbox"]');
    var widgets = [];
    checkboxes.forEach(function(cb) { if (cb.checked) widgets.push(cb.value); });

    fetch('{{ route("dashboard.widgets") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
        },
        body: JSON.stringify({ widgets: widgets }),
    }).then(function() {
        location.reload();
    });
}
</script>
@endsection
