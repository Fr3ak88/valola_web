@extends('layouts.customer')

@section('title', 'Ticket #{{ $ticket->id }}')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Ticket #{{ $ticket->id }}</div>
        <div class="page-subtitle">{{ $ticket->subject }}</div>
    </div>
    <a href="{{ route('customer.support.index') }}" class="btn btn-secondary">
        <i data-lucide="arrow-left" width="16" height="16"></i> {{ __('support.back') }}
    </a>
</div>

<div class="card mb-4">
    <div class="card-header">
        <div class="card-title">{{ __('support.details') }}</div>
    </div>
    <div class="card-body">
        <table class="article-table">
            <tbody>
                <tr><td class="article-sku" style="width:140px">{{ __('support.status') }}</td><td>
                    @if($ticket->status === 'open')
                        <span class="badge badge-warning">{{ $ticket->status_label }}</span>
                    @elseif($ticket->status === 'in_progress')
                        <span class="badge badge-info">{{ $ticket->status_label }}</span>
                    @else
                        <span class="badge badge-success">{{ $ticket->status_label }}</span>
                    @endif
                </td></tr>
                <tr><td class="article-sku">{{ __('support.category') }}</td><td>{{ $ticket->category }}</td></tr>
                <tr><td class="article-sku">{{ __('support.priority') }}</td><td>{{ $ticket->priority }}</td></tr>
                <tr><td class="article-sku">{{ __('support.created') }}</td><td>{{ $ticket->created_at->format('d.m.Y H:i') }}</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <div class="card-title">{{ __('support.history') }}</div>
    </div>
    <div class="card-body" style="padding:var(--space-4)">
        @php
            $allMessages = collect();
            $firstMsg = $ticket->messages->first();
            $firstMsgAttachments = ($firstMsg && $firstMsg->message === $ticket->message && !empty($firstMsg->attachments))
                ? $firstMsg->attachments
                : [];
            $allMessages->push((object)[
                'sender' => __('support.you'),
                'sender_type' => 'customer',
                'message' => $ticket->message,
                'created_at' => $ticket->created_at,
                'is_internal' => false,
                'attachments' => $firstMsgAttachments,
            ]);
            $followUpMessages = $ticket->messages->reject(
                fn ($message) => $message->message === '' && !empty($message->attachments),
            );
            foreach ($followUpMessages as $msg) {
                $allMessages->push($msg);
            }
            $allMessages = $allMessages->sortBy('created_at');
        @endphp

        <div class="chat-container" style="display:flex;flex-direction:column;gap:var(--space-4);max-height:60vh;overflow-y:auto;padding:var(--space-2) 0">
            @foreach($allMessages as $msg)
            @php
                $senderName = $msg->sender ?? $msg->sender_name ?? ($msg->customer_id ? 'Sie' : 'Support');
                $initials = collect(explode(' ', $senderName))->map(fn($w) => Str::upper($w[0]))->take(2)->implode('');
            @endphp
            <div class="chat-message {{ $msg->sender_type === 'customer' ? 'customer' : 'agent' }}" style="display:flex;{{ $msg->sender_type === 'customer' ? 'justify-content:flex-end' : 'justify-content:flex-start' }};gap:var(--space-2)">
                @if($msg->sender_type !== 'customer')
                <div class="avatar" style="width:32px;height:32px;border-radius:50%;background:var(--color-success-highlight);color:var(--color-success);display:flex;align-items:center;justify-content:center;font-size:var(--text-xs);font-weight:600;flex-shrink:0">
                    {{ $initials }}
                </div>
                @endif
                <div class="message-wrapper" style="max-width:80%;display:flex;flex-direction:column;{{ $msg->sender_type === 'customer' ? 'align-items:flex-end' : 'align-items:flex-start' }};gap:var(--space-1)">
                    <div class="message-header" style="display:flex;align-items:center;gap:var(--space-2);font-size:var(--text-xs);color:var(--color-text-muted)">
                        @if($msg->sender_type === 'customer')
                        <span class="font-medium text-primary">{{ __('support.you') }}</span>
                        @else
                        <span class="font-medium text-success">{{ $msg->sender_name ?? 'Support' }}</span>
                        @endif
                        <span>{{ $msg->created_at->format('d.m.Y H:i') }}</span>
                        @if($msg->is_internal ?? false)
                            <span class="badge badge-secondary badge-sm">{{ __('support.internal') }}</span>
                        @endif
                    </div>
                    <div class="message-bubble {{ $msg->sender_type === 'customer' ? 'customer' : 'agent' }}" style="padding:var(--space-3) var(--space-4);border-radius:var(--radius-lg);{{ $msg->sender_type === 'customer' ? 'background:var(--color-primary-highlight);color:var(--color-primary);border-bottom-right-radius:4px' : 'background:var(--color-success-highlight);color:var(--color-success);border-bottom-left-radius:4px' }};word-wrap:break-word">
                        {{ $msg->message }}
                        @if($msg->attachments_array ?? [])
                        <div class="attachments" style="margin-top:var(--space-2);display:flex;flex-direction:column;gap:var(--space-1)">
                            @foreach($msg->attachment_urls as $att)
                            @if(str_starts_with($att['mime'], 'image/'))
                            <a href="{{ $att['url'] }}" class="attachment-link image-preview" data-url="{{ $att['url'] }}" data-name="{{ $att['name'] }}" style="display:flex;align-items:center;gap:var(--space-2);padding:var(--space-2) var(--space-3);background:rgba(255,255,255,0.1);border-radius:var(--radius-md);border:1px solid currentColor;color:inherit;text-decoration:none;font-size:var(--text-sm);transition:all var(--transition)">
                                <img src="{{ $att['url'] }}" alt="{{ $att['name'] }}" style="width:32px;height:32px;object-fit:cover;border-radius:var(--radius-sm);border:1px solid rgba(255,255,255,0.2)">
                                <div style="display:flex;flex-direction:column;flex:1">
                                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $att['name'] }}</span>
                                    <span style="font-size:var(--text-xs);opacity:0.7">{{ number_format($att['size'] / 1024, 1) }} KB</span>
                                </div>
                            </a>
                            @else
                            <a href="{{ $att['url'] }}" target="_blank" class="attachment-link" style="display:flex;align-items:center;gap:var(--space-2);padding:var(--space-2) var(--space-3);background:rgba(255,255,255,0.1);border-radius:var(--radius-md);border:1px solid currentColor;color:inherit;text-decoration:none;font-size:var(--text-sm);transition:all var(--transition)">
                                @if(str_starts_with($att['mime'], 'application/pdf'))
                                <i data-lucide="file-text" width="16" height="16"></i>
                                @else
                                <i data-lucide="file" width="16" height="16"></i>
                                @endif
                                <span style="flex:1;text-align:{{ $msg->sender_type === 'customer' ? 'right' : 'left' }};overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $att['name'] }}</span>
                                <span style="font-size:var(--text-xs);opacity:0.7">{{ number_format($att['size'] / 1024, 1) }} KB</span>
                            </a>
                            @endif
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>
                @if($msg->sender_type === 'customer')
                <div class="avatar" style="width:32px;height:32px;border-radius:50%;background:var(--color-primary-highlight);color:var(--color-primary);display:flex;align-items:center;justify-content:center;font-size:var(--text-xs);font-weight:600;flex-shrink:0">
                    {{ $initials }}
                </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</div>

@if($ticket->status !== 'closed')
<div class="card">
    <div class="card-header">
        <div class="card-title">{{ __('support.reply') }}</div>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('customer.support.reply', $ticket) }}" enctype="multipart/form-data">
            @csrf
            <div class="field" style="margin-bottom:var(--space-4)">
                <label>{{ __('support.your_reply') }}</label>
                <textarea name="message" class="inp" rows="4" placeholder="{{ __('support.reply_to_customer') }}" required></textarea>
            </div>
            <div class="field" style="margin-bottom:var(--space-4)">
                <label>{{ __('support.attachments') }}</label>
                <input type="file" name="attachments[]" class="inp" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.gif,.txt,.csv,.zip">
                <div class="field-hint">{{ __('support.multiple_files') }}</div>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%">
                <i data-lucide="send" width="16" height="16"></i> {{ __('support.send') }}
            </button>
        </form>
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.querySelector('.chat-container');
    if (container) {
        container.scrollTop = container.scrollHeight;
    }
    lucide.createIcons();
    
    // Image preview modal
    const modal = document.getElementById('imagePreviewModal');
    const modalImg = document.getElementById('imagePreviewImg');
    const modalName = document.getElementById('imagePreviewName');
    const modalDownload = document.getElementById('imagePreviewDownload');
    
    document.querySelectorAll('.image-preview').forEach(link => {
        link.addEventListener('click', e => {
            e.preventDefault();
            modalImg.src = link.dataset.url;
            modalName.textContent = link.dataset.name;
            modalDownload.href = link.dataset.url;
            modalDownload.download = link.dataset.name;
            modal.classList.add('open');
        });
    });
    
    modal?.addEventListener('click', e => {
        if (e.target === modal) modal.classList.remove('open');
    });
});
</script>

<div id="imagePreviewModal" class="modal-overlay" onclick="if(event.target===this)this.classList.remove('open')" style="display:none;position:fixed;inset:0;z-index:100;background:rgba(0,0,0,.9);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:var(--space-6)">
    <div class="modal-card" style="max-width:90vw;max-height:90vh;display:flex;flex-direction:column;background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-xl);overflow:hidden;box-shadow:var(--shadow-lg)">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:var(--space-4);border-bottom:1px solid var(--color-border)">
            <span id="imagePreviewName" style="font-weight:500;color:var(--color-text);max-width:70vw;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"></span>
            <div style="display:flex;gap:var(--space-2);align-items:center">
                <a id="imagePreviewDownload" href="#" download class="btn btn-sm btn-secondary" style="display:flex;align-items:center;gap:var(--space-1)">
                    <i data-lucide="download" width="14" height="14"></i> {{ __('support.download') }}
                </a>
                <button onclick="document.getElementById('imagePreviewModal').classList.remove('open')" class="icon-btn" style="width:36px;height:36px;border-radius:var(--radius-md);color:var(--color-text-muted)">
                    <i data-lucide="x" width="18" height="18"></i>
                </button>
            </div>
        </div>
        <img id="imagePreviewImg" src="" alt="Vorschau" style="max-width:100%;max-height:70vh;object-fit:contain">
    </div>
</div>
@endsection
