@extends('layouts.admin')

@section('title', __('shared.users') . ' — Admin')

@section('content')
<div class="page-header">
    <div class="page-title">{{ __('shared.users') }}</div>
    <div class="page-subtitle">{{ __('shared.all_companies') }}</div>
</div>

<div class="action-bar">
    <div class="action-bar-left">
        <span class="article-sku">{{ __('shared.company_count', ['count' => $users->count()]) }}</span>
    </div>
</div>

<div class="card">
    @if($users->isEmpty())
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
                    <th style="text-align:right">{{ __('shared.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                <tr>
                    <td><b>{{ $user->name }}</b></td>
                    <td class="article-sku">{{ $user->email }}</td>
                    <td>{{ $user->tenant?->company ?? '—' }}</td>
                    <td class="article-sku">{{ $user->created_at->format('d.m.Y') }}</td>
                    <td>
                        @if($user->role === 'superadmin')
                            <span class="status-badge status-ok"><i data-lucide="shield" width="10" height="10"></i> {{ __('shared.superadmin_label') }}</span>
                        @elseif($user->role === 'firmenadmin')
                            <span class="status-badge status-warn"><i data-lucide="shield" width="10" height="10"></i> {{ __('shared.firmenadmin_label') }}</span>
                        @else
                            <span class="status-badge status-pending">{{ __('shared.user_label') }}</span>
                        @endif
                    </td>
                    <td style="text-align:right">
                        <a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-secondary">{{ __('shared.details') }}</a>
                        @if($user->id !== auth()->id())
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" style="display:inline" onsubmit="return confirm('{{ __('shared.confirm_delete_user') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger">
                                <i data-lucide="trash-2" width="14" height="14"></i>
                            </button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
