@extends('layouts.app')

@section('title', $message->decoded_subject)

@section('content')
<div class="page-header">
    <a href="{{ route('email.index', ['account' => $message->account_id, 'folder' => $message->folder_id]) }}" class="btn btn-sm btn-ghost" style="margin-bottom:var(--space-3)"><i data-lucide="arrow-left" width="14" height="14"></i> {{ __('email.back_to_mailbox') }}</a>
    <div class="page-title">{{ $message->decoded_subject }}</div>
    <div class="page-subtitle">{{ $message->from_name ?: $message->from_address ?: __('email.unknown_sender') }} @if($message->received_at) · {{ $message->received_at->format('d.m.Y H:i') }}@endif</div>
    <div style="display:flex;gap:var(--space-3);margin-top:var(--space-5)"><button type="button" class="btn btn-secondary" data-compose="reply"><i data-lucide="reply" width="16" height="16"></i> {{ __('email.reply') }}</button><button type="button" class="btn btn-secondary" data-compose="forward"><i data-lucide="forward" width="16" height="16"></i> {{ __('email.forward') }}</button><form method="POST" action="{{ route('email.messages.destroy', $message) }}" onsubmit="return confirm(@json(__('email.delete_confirm')))" style="margin-left:auto">@csrf @method('DELETE')<input type="hidden" name="account" value="{{ $message->account_id }}"><button type="submit" class="btn btn-danger"><i data-lucide="trash-2" width="16" height="16"></i> {{ __('email.delete') }}</button></form></div>
</div>

<form id="compose-form" method="POST" action="{{ route('email.messages.send', $message) }}" class="card" style="display:none;width:100%;max-width:none">@csrf<input type="hidden" name="account" value="{{ $message->account_id }}"><input type="hidden" name="action" id="compose-action"><div class="card-title" id="compose-title"></div><div class="field"><label for="compose-to">{{ __('email.recipient') }}</label><input id="compose-to" name="to" type="email" class="inp"></div><div class="field"><label for="compose-body">{{ __('email.message') }}</label><textarea id="compose-body" name="body" class="inp" rows="8"></textarea></div><div style="display:flex;justify-content:flex-end;gap:var(--space-3);margin-top:var(--space-5)"><button type="button" class="btn btn-secondary" onclick="document.getElementById('compose-form').style.display='none'">{{ __('email.cancel') }}</button><button type="submit" class="btn btn-primary"><i data-lucide="send" width="16" height="16"></i> {{ __('email.send') }}</button></div></form>

@if($html)
    <div class="card" style="width:100%;max-width:none;padding:0;overflow:hidden"><iframe title="{{ __('email.html_email') }}" sandbox referrerpolicy="no-referrer" srcdoc="{{ $html }}" style="display:block;width:100%;min-height:40rem;border:0;background:#fff"></iframe></div>
@else
    <div class="card" style="width:100%;max-width:none"><pre style="margin:0;white-space:pre-wrap;overflow-wrap:anywhere;font-family:var(--font-mono);font-size:var(--text-sm);line-height:1.6">{{ $body }}</pre></div>
@endif
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-compose]').forEach(button => button.addEventListener('click', () => {
    const reply = button.dataset.compose === 'reply';
    document.getElementById('compose-action').value = button.dataset.compose;
    document.getElementById('compose-title').textContent = reply ? @json(__('email.reply_compose')) : @json(__('email.forward_compose'));
    document.getElementById('compose-to').value = reply ? @json($message->from_address) : '';
    document.getElementById('compose-form').style.display = 'block';
}));
</script>
@endpush
