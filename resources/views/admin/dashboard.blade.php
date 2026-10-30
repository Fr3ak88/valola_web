@extends('layouts.admin')

@section('title', __('shared.admin_dashboard'))

@section('content')
<div class="page-header">
    <div class="page-title">{{ __('shared.admin_dashboard') }}</div>
    <div class="page-subtitle">{{ __('shared.admin_overview') }}</div>
</div>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-label">{{ __('shared.users') }}</div>
        <div class="stat-value primary">{{ $stats['users'] }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">{{ __('shared.companies') }}</div>
        <div class="stat-value">{{ $stats['tenants'] }}</div>
    </div>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-title">
        <i data-lucide="activity" width="16" height="16"></i> {{ __('shared.last_online') }}
    </div>
    @if($recentlyActiveUsers->isEmpty())
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
            {{ __('shared.no_user_activity') }}
        </div>
    @else
        <table class="article-table">
            <thead>
                <tr>
                    <th>{{ __('shared.name') }}</th>
                    <th>{{ __('shared.email') }}</th>
                    <th>{{ __('shared.company') }}</th>
                    <th>{{ __('shared.last_seen') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentlyActiveUsers as $user)
                <tr>
                    <td><b>{{ $user->name }}</b></td>
                    <td class="article-sku">{{ $user->email }}</td>
                    <td>{{ $user->tenant?->company ?? '—' }}</td>
                    <td class="article-sku">{{ $user->last_seen_at->format('d.m.Y H:i') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-title">
        <i data-lucide="users" width="16" height="16"></i> {{ __('shared.recent_registrations') }}
    </div>
    @if($recentUsers->isEmpty())
        <div style="text-align:center;padding:var(--space-10) 0;color:var(--color-text-faint)">
            {{ __('shared.no_users') }}
        </div>
    @else
        <table class="article-table">
            <thead>
                <tr>
                    <th>{{ __('shared.name') }}</th>
                    <th>{{ __('shared.email') }}</th>
                    <th>{{ __('shared.company') }}</th>
                    <th>{{ __('shared.registered') }}</th>
                    <th>{{ __('shared.status_label') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentUsers as $user)
                <tr>
                    <td><b>{{ $user->name }}</b></td>
                    <td class="article-sku">{{ $user->email }}</td>
                    <td>{{ $user->tenant?->company ?? '—' }}</td>
                    <td class="article-sku">{{ $user->created_at->format('d.m.Y H:i') }}</td>
                    <td>
                        @if($user->role === 'superadmin')
                            <span class="status-badge status-ok"><i data-lucide="shield" width="10" height="10"></i> {{ __('shared.superadmin_label') }}</span>
                        @elseif($user->role === 'firmenadmin')
                            <span class="status-badge status-warn"><i data-lucide="shield" width="10" height="10"></i> {{ __('shared.firmenadmin_label') }}</span>
                        @else
                            <span class="status-badge status-pending">{{ __('shared.user_label') }}</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
