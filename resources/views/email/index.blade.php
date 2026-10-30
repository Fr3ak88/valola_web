@extends('layouts.app')
@section('title', __('email.client_title'))
@section('content')
<div class="page-header"><div class="page-title">{{ __('email.client_title') }}</div><div class="page-subtitle">{{ __('email.client_subtitle') }}</div></div>
<style>.email-client{display:grid;grid-template-columns:minmax(20rem,25rem) minmax(0,1fr);gap:var(--space-6)}.email-client-folder{display:flex;gap:var(--space-2);padding:var(--space-2);color:var(--color-text-muted);text-decoration:none}.email-client-folder.active{color:var(--color-primary);font-weight:600}.email-client-account{color:var(--color-primary);font-weight:600;background:var(--color-primary-highlight);border-radius:var(--radius-md)}.email-client-folders{position:relative;margin:var(--space-2) 0 0;padding-left:var(--space-3)}.email-client-folders summary{cursor:pointer;padding:var(--space-2);color:var(--color-text-muted)}.email-client-folders summary.email-client-account{padding-right:var(--space-8);color:var(--color-primary)}.email-client-sync{position:absolute;top:var(--space-1);right:0}.email-client-message{display:flex;align-items:center;gap:var(--space-3);padding:var(--space-3) 0;border-top:1px solid var(--color-border)}.email-client-message-link{min-width:0;flex:1;color:inherit;text-decoration:none}.email-client-message-subject{font-weight:600}.email-client-message-meta,.email-client-usage{color:var(--color-text-muted);font-size:var(--text-xs)}@media(max-width:900px){.email-client{grid-template-columns:1fr}}</style>
@if($account)
    <div class="email-client">
        <aside class="card" style="margin:0">
            <div class="card-title">{{ __('email.accounts') }}</div>
            @foreach($accounts as $item)
                @if($item->id === $account->id)
                    <details class="email-client-folders" open>
                        <summary class="email-client-account">{{ $item->oauth_email ?: $item->imap_username ?: $item->smtp_from_address ?: $item->account_name }}</summary>
                        <form method="POST" action="{{ route('email.sync') }}" class="email-client-sync">@csrf<input type="hidden" name="account" value="{{ $account->id }}"><button class="btn btn-secondary btn-sm" aria-label="{{ __('email.sync_mailbox') }}" title="{{ __('email.sync_mailbox') }}"><i data-lucide="refresh-cw" width="14" height="14"></i></button></form>
                        @if($mailboxError)
                            <div class="field-hint">{{ $mailboxError }}</div>
                        @else
                            @foreach($folders as $folder)
                                <a href="{{ route('email.index', ['account' => $account->id, 'folder' => $folder['id']]) }}" class="email-client-folder {{ $selectedFolder === $folder['id'] ? 'active' : '' }}">{{ $folder['name'] }} @if($folder['unread'])({{ $folder['unread'] }})@endif</a>
                            @endforeach
                        @endif
                    </details>
                @else
                    <a class="email-client-folder email-client-account" href="{{ route('email.index', ['account' => $item->id]) }}">{{ $item->oauth_email ?: $item->imap_username ?: $item->smtp_from_address ?: $item->account_name }}</a>
                @endif
            @endforeach
        </aside>
        <section class="card" style="margin:0">
            <div class="card-title" style="margin-bottom:var(--space-5)">{{ $account->account_name }}</div>
            @php($used=$storage?->used_bytes??0)
            <div class="email-client-usage">{{ __('email.storage') }}: {{ number_format($used / 1073741824, 2, ',', '.') }} GB / {{ number_format($limit / 1073741824, 0, ',', '.') }} GB</div>
            <div class="email-client-usage">{{ __('email.email_accounts') }}: {{ $accountLimit === null ? __('email.unlimited_free') : __('email.available_in_plan', ['count' => $accountCount, 'limit' => $accountLimit]) }}.</div>
            @forelse($messages as $message)
                <article class="email-client-message">
                    <a href="{{ route('email.messages.show', ['message' => $message, 'account' => $account->id]) }}" class="email-client-message-link"><div class="email-client-message-subject">{{ $message->decoded_subject }}</div><div class="email-client-message-meta">{{ $message->from_name ?: $message->from_address ?: __('email.unknown_sender') }}</div></a>
                    <form method="POST" action="{{ route('email.messages.destroy', $message) }}" onsubmit="return confirm(@json(__('email.delete_confirm')))">@csrf @method('DELETE')<input type="hidden" name="account" value="{{ $account->id }}"><button type="submit" class="btn btn-danger btn-sm" aria-label="{{ __('email.delete_email') }}"><i data-lucide="trash-2" width="14" height="14"></i></button></form>
                </article>
            @empty
                <div class="field-hint">{{ __('email.no_messages') }}</div>
            @endforelse
        </section>
    </div>
@else
    <div class="card"><div class="card-title">{{ __('email.inbox') }}</div><p class="field-hint">{{ __('email.connect_mailbox', ['settings' => __('email.settings')]) }}</p></div>
@endif
@endsection
