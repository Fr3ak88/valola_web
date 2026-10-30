@extends('layouts.app')

@section('title', 'Ticket #' . $ticket->id)

@section('content')
@php
    $creator = $ticket->customer_email ? \App\Models\User::where('email', $ticket->customer_email)->first() : null;
    $creatorName = $creator ? $creator->name : ($ticket->customer ? $ticket->customer->name : null);
    $creatorInitials = $creatorName ? collect(explode(' ', $creatorName))->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('') : '?';
@endphp
<div class="page-header">
    <div>
        <div class="page-title">Ticket #{{ $ticket->id }} {{ $ticket->subject }}</div>
    </div>
    <a href="{{ route('support.index') }}" class="btn btn-secondary">
        <i data-lucide="arrow-left" width="16" height="16"></i> Zur&uuml;ck
    </a>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:var(--space-4)">
        <div>
            <div class="card-title" style="font-size:var(--text-lg);font-weight:600">Ticket #{{ $ticket->id }}</div>
            <div style="color:var(--color-text-muted);font-size:var(--text-sm);margin-top:var(--space-1)">{{ $ticket->subject }}</div>
        </div>
        <div style="display:flex;align-items:center;gap:var(--space-2);flex-wrap:wrap">
            <form method="POST" action="{{ route('support.update-status', $ticket) }}" style="display:inline-flex;align-items:center;gap:var(--space-2)">
                @csrf
                @method('PUT')
                <select name="status" class="inp" style="width:auto;min-width:160px" onchange="this.form.submit()">
                    <option value="open" {{ $ticket->status === 'open' ? 'selected' : '' }}>Offen</option>
                    <option value="in_progress" {{ $ticket->status === 'in_progress' ? 'selected' : '' }}>In Bearbeitung</option>
                    <option value="closed" {{ $ticket->status === 'closed' ? 'selected' : '' }}>Geschlossen</option>
                </select>
            </form>
            @if(auth()->user()->canManageUsers())
                <button type="button" class="btn btn-danger" onclick="openDeleteTicketModal()">{{ __('support.delete') }}</button>
            @endif
        </div>
    </div>
    <div class="card-body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:var(--space-4)">
        <div style="display:flex;align-items:center;gap:var(--space-3);padding:var(--space-3);background:var(--color-surface-2);border-radius:var(--radius-md)">
            <div style="width:40px;height:40px;border-radius:var(--radius-md);background:var(--color-primary-highlight);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i data-lucide="user" width="20" height="20" style="color:var(--color-primary)"></i>
            </div>
            <div style="min-width:0">
                <div style="font-size:var(--text-xs);color:var(--color-text-muted);margin-bottom:2px">Erstellt von</div>
                <div style="font-weight:500;font-size:var(--text-sm);overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $ticket->customer ? $ticket->customer->name : ($creatorName ?? 'Unbekannt') }}</div>
                <div style="font-size:var(--text-xs);color:var(--color-text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $ticket->customer_email }}</div>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:var(--space-3);padding:var(--space-3);background:var(--color-surface-2);border-radius:var(--radius-md)">
            <div style="width:40px;height:40px;border-radius:var(--radius-md);background:var(--color-success-highlight);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i data-lucide="tag" width="20" height="20" style="color:var(--color-success)"></i>
            </div>
            <div>
                <div style="font-size:var(--text-xs);color:var(--color-text-muted);margin-bottom:2px">Kategorie</div>
                <span class="badge badge-secondary">{{ $ticket->category }}</span>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:var(--space-3);padding:var(--space-3);background:var(--color-surface-2);border-radius:var(--radius-md)">
            <div style="width:40px;height:40px;border-radius:var(--radius-md);background:{{ $ticket->priority === 'high' ? 'var(--color-danger-highlight)' : ($ticket->priority === 'low' ? 'var(--color-info-highlight)' : 'var(--color-warning-highlight)') }};display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i data-lucide="flag" width="20" height="20" style="color:{{ $ticket->priority === 'high' ? 'var(--color-danger)' : ($ticket->priority === 'low' ? 'var(--color-info)' : 'var(--color-warning)') }}"></i>
            </div>
            <div>
                <div style="font-size:var(--text-xs);color:var(--color-text-muted);margin-bottom:2px">Priorit&auml;t</div>
                <span class="badge @if($ticket->priority === 'high') badge-danger @elseif($ticket->priority === 'low') badge-info @else badge-secondary @endif">{{ $ticket->priority_label }}</span>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:var(--space-3);padding:var(--space-3);background:var(--color-surface-2);border-radius:var(--radius-md)">
            <div style="width:40px;height:40px;border-radius:var(--radius-md);background:var(--color-warning-highlight);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i data-lucide="clock" width="20" height="20" style="color:var(--color-warning)"></i>
            </div>
            <div>
                <div style="font-size:var(--text-xs);color:var(--color-text-muted);margin-bottom:2px">Erstellt am</div>
                <div style="font-weight:500;font-size:var(--text-sm)"><time datetime="{{ $ticket->created_at->utc()->toIso8601String() }}" data-local-time>{{ $ticket->created_at->format('d.m.Y H:i') }}</time></div>
            </div>
        </div>
    </div>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-header">
        <div class="card-title">Verlauf</div>
    </div>
    <div class="card-body" style="padding:0">
        @php
            $allMessages = collect();
            $firstMsg = $ticket->messages->first();
            $firstMsgAttachments = ($firstMsg && $firstMsg->message === '' && !empty($firstMsg->attachments))
                ? $firstMsg->attachments
                : [];
            $firstMsgObj = (object)[
                'id' => $firstMsg?->id,
                'sender' => $ticket->customer ? $ticket->customer->name : ($creatorName ?? 'Unbekannt'),
                'sender_type' => 'creator',
                'message' => $ticket->message,
                'created_at' => $ticket->created_at,
                'is_internal' => false,
                'attachments' => $firstMsgAttachments,
                'attachments_array' => $firstMsgAttachments,
                'attachment_urls' => collect($firstMsgAttachments)->map(fn($f) => [
                    'name' => $f['name'] ?? '',
                    'path' => $f['path'] ?? '',
                    'url' => $f['path'] ? \Illuminate\Support\Facades\Storage::url($f['path']) : '',
                    'size' => $f['size'] ?? 0,
                    'mime' => $f['mime'] ?? '',
                ])->all(),
            ];
            $allMessages->push($firstMsgObj);
            $followUpMessages = $ticket->messages->reject(
                fn ($message) => $message->message === '' && !empty($message->attachments),
            );
            foreach ($followUpMessages as $msg) {
                $msg->sender_type = $msg->user_id ? 'agent' : 'customer';
                $allMessages->push($msg);
            }
            $allMessages = $allMessages->sortBy('created_at');
        @endphp

        <div class="chat-container" style="display:flex;flex-direction:column;gap:var(--space-4);padding:var(--space-4);max-height:60vh;overflow-y:auto">
            @foreach($allMessages as $msg)
            @php
                $senderName = $msg->sender ?? $msg->sender_name ?? ($msg->customer_id ? ($ticket->customer?->name ?? 'Kunde') : 'Support');
                $initials = collect(explode(' ', $senderName))->map(fn($w) => Str::upper($w[0]))->take(2)->implode('');
                $isCreator = $msg->sender_type === 'creator';
                $isAgent = $msg->sender_type === 'agent';
                $bubbleDir = $isCreator ? '' : 'flex-direction:row-reverse';
                $bubbleRadius = $isCreator ? 'border-top-left-radius:0' : 'border-top-right-radius:0';
                $bgColor = $isCreator ? 'var(--color-primary-highlight)' : 'var(--color-success-highlight)';
                $borderColor = $isCreator ? 'var(--color-primary)' : 'var(--color-success)';
                $textColor = $isCreator ? 'var(--color-primary)' : 'var(--color-success)';
            @endphp
            <div class="chat-message {{ $isCreator ? 'customer' : 'agent' }}" style="display:flex;gap:var(--space-3);{{ $bubbleDir }}">
                <div class="avatar" style="width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:var(--text-xs);font-weight:600;color:#fff;background:{{ $isCreator ? 'var(--color-primary)' : 'var(--color-success)' }};flex-shrink:0">
                    {{ $initials }}
                </div>
                <div class="message-bubble" style="flex:1;max-width:80%;padding:var(--space-3) var(--space-4);border-radius:var(--radius-lg);background:{{ $bgColor }};border:1px solid {{ $borderColor }};{{ $bubbleRadius }}">
                    <div class="message-header" style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-2);font-size:var(--text-xs);color:var(--color-text-muted)">
                        <span class="font-medium" style="color:{{ $textColor }}">{{ $senderName }}</span>
                        <span><time datetime="{{ $msg->created_at->utc()->toIso8601String() }}" data-local-time>{{ $msg->created_at->format('d.m.Y H:i') }}</time></span>
                        @if($msg->is_internal ?? false)
                            <span class="badge badge-secondary badge-sm">Intern</span>
                        @endif
                    </div>
                    <div class="message-content" style="white-space:pre-wrap;line-height:1.6">{{ $msg->message }}</div>
                    @if(count($msg->attachments_array ?? []) > 0)
                    <div class="message-attachments" style="margin-top:var(--space-3);display:flex;flex-wrap:wrap;gap:var(--space-2)">
                        @foreach($msg->attachment_urls as $att)
                        @php($attachmentUrl = route('support.attachment', ['ticketId' => $ticket->id, 'messageId' => $msg->id, 'attachment' => $loop->index]))
                        @if(str_starts_with($att['mime'], 'image/'))
                        <a href="{{ $attachmentUrl }}" class="attachment-link image-preview" data-url="{{ $attachmentUrl }}" data-name="{{ $att['name'] }}" style="display:inline-flex;align-items:center;gap:var(--space-2);padding:var(--space-2) var(--space-3);background:var(--color-surface-2);border:1px solid var(--color-border);border-radius:var(--radius-md);font-size:var(--text-sm);color:var(--color-text);text-decoration:none;transition:all var(--transition);position:relative">
                            <img src="{{ $attachmentUrl }}" alt="{{ $att['name'] }}" style="width:40px;height:40px;object-fit:cover;border-radius:var(--radius-sm);border:1px solid var(--color-border)">
                            <div style="display:flex;flex-direction:column">
                                <span style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $att['name'] }}</span>
                                <span class="text-muted" style="font-size:var(--text-xs)">{{ number_format($att['size'] / 1024, 1) }} KB</span>
                            </div>
                        </a>
                        @else
                        <a href="{{ $attachmentUrl }}" target="_blank" class="attachment-link" style="display:inline-flex;align-items:center;gap:var(--space-2);padding:var(--space-2) var(--space-3);background:var(--color-surface-2);border:1px solid var(--color-border);border-radius:var(--radius-md);font-size:var(--text-sm);color:var(--color-text);text-decoration:none;transition:all var(--transition)">
                            <i data-lucide="{{ str_contains($att['mime'], 'pdf') ? 'file-text' : 'file' }}" width="16" height="16"></i>
                            <span>{{ $att['name'] }}</span>
                            <span class="text-muted" style="font-size:var(--text-xs)">{{ number_format($att['size'] / 1024, 1) }} KB</span>
                        </a>
                        @endif
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

@if(auth()->user()->hasModule('time_tracking'))
<div class="card" style="margin-top:var(--space-6)">
    <div class="card-header"><div class="card-title"><i data-lucide="clock-3" width="16" height="16"></i> Zeit erfassen</div></div>
    <div class="card-body">
        <div style="margin-bottom:var(--space-4);font-size:var(--text-sm);color:var(--color-text-muted)">Bisher erfasst: <strong style="color:var(--color-text)">{{ intdiv($trackedMinutes, 60) }}:{{ str_pad((string) ($trackedMinutes % 60), 2, '0', STR_PAD_LEFT) }} Std.</strong></div>
        <form method="POST" action="{{ route('zeiterfassung.store') }}">
            @csrf
            <input type="hidden" name="support_ticket_id" value="{{ $ticket->id }}">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:var(--space-4)">
                <div class="field"><label for="time_entry_date">Datum</label><input type="date" id="time_entry_date" name="entry_date" class="inp" value="{{ old('entry_date', now()->format('Y-m-d')) }}" required></div>
                <div class="field"><label for="time_entry_minutes">Dauer in Minuten</label><input type="number" id="time_entry_minutes" name="minutes" class="inp" min="1" max="1440" value="{{ old('minutes') }}" required></div>
            </div>
            <div class="field"><label for="time_entry_description">Beschreibung</label><textarea id="time_entry_description" name="description" class="inp" rows="2" placeholder="Woran hast du gearbeitet?">{{ old('description') }}</textarea></div>
            @if($errors->any())<div class="field-error" style="margin-bottom:var(--space-4)">{{ $errors->first() }}</div>@endif
            <button type="submit" class="btn btn-primary"><i data-lucide="save" width="16" height="16"></i> Zeit speichern</button>
        </form>
        @if($timeEntries->isNotEmpty())
            <div style="margin-top:var(--space-5);padding-top:var(--space-4);border-top:1px solid var(--color-border)">
                @foreach($timeEntries as $entry)
                    <div style="display:flex;justify-content:space-between;gap:var(--space-4);padding:var(--space-2) 0;{{ !$loop->last ? 'border-bottom:1px solid var(--color-border)' : '' }}"><span>{{ $entry->entry_date->format('d.m.Y') }} · {{ $entry->author_name }}@if($entry->description) · {{ $entry->description }}@endif</span><strong>{{ intdiv($entry->minutes, 60) }}:{{ str_pad((string) ($entry->minutes % 60), 2, '0', STR_PAD_LEFT) }} Std.</strong></div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endif

@include('components.documents', ['documentable' => $ticket, 'documentableType' => 'support_ticket', 'customerId' => $ticket->customer_id])

@if($ticket->status !== 'closed')
<div class="card" style="margin-top:var(--space-6)">
    <div class="card-header">
        <div class="card-title">Antworten</div>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('support.reply', $ticket) }}" enctype="multipart/form-data">
            @csrf
            <div class="field" style="margin-bottom:var(--space-4)">
                <label>Ihre Antwort</label>
                <textarea name="message" class="inp" rows="4" placeholder="Antwort an den Kunden..." required></textarea>
                <div class="field-hint">Diese Antwort ist f&uuml;r den Kunden sichtbar</div>
            </div>
            <div class="field" style="margin-bottom:var(--space-4)">
                <label>Anh&auml;nge</label>
                <input type="file" name="attachments[]" class="inp" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.gif,.txt">
                <div class="field-hint">Mehrere Dateien m&ouml;glich (max. 10MB pro Datei)</div>
            </div>
            <div style="display:flex;gap:var(--space-3);justify-content:flex-end">
                <a href="{{ route('support.index') }}" class="btn btn-secondary">
                    <i data-lucide="x" width="16" height="16"></i> Abbrechen
                </a>
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="send" width="16" height="16"></i> Senden
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@if(auth()->user()->canManageUsers())
<div id="deleteTicketModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="deleteTicketTitle" onclick="if(event.target===this)closeDeleteTicketModal()">
    <div class="modal-card">
        <div id="deleteTicketTitle" class="card-title">{{ __('support.delete_ticket') }}</div>
        <p style="margin:var(--space-3) 0 0;color:var(--color-text-muted)">{{ __('support.confirm_delete') }}</p>
        <p style="margin:var(--space-3) 0 0;font-weight:600">{{ $ticket->subject }}</p>
        <form method="POST" action="{{ route('support.destroy', $ticket) }}" style="display:flex;justify-content:flex-end;gap:var(--space-3);margin-top:var(--space-6)">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-secondary" onclick="closeDeleteTicketModal()">{{ __('support.cancel') }}</button>
            <button type="submit" class="btn btn-danger">{{ __('support.delete') }}</button>
        </form>
    </div>
</div>
@endif

<style>
.chat-container { scroll-behavior: smooth; }
.chat-message.customer .message-bubble { border-top-right-radius: 0; }
.chat-message.agent .message-bubble { border-top-left-radius: 0; }
.attachment-link:hover { background:var(--color-surface-dynamic); border-color:var(--color-primary); }
.attachment-link.image-preview img { transition:transform var(--transition); }
.attachment-link.image-preview:hover img { transform:scale(1.05); }
.modal-overlay { display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,.5);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:var(--space-6); }
.modal-overlay.open { display:flex; }
.modal-card { width:100%;max-width:32rem;background:var(--color-surface);border-radius:var(--radius-xl);padding:var(--space-6);box-shadow:var(--shadow-lg); }
</style>

<!-- Image Preview Modal -->
<div id="imageModal" class="modal-overlay" onclick="if(event.target===this)closeImageModal()" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,0.9);align-items:center;justify-content:center;padding:var(--space-6)">
    <div class="modal-content" style="max-width:90vw;max-height:90vh;position:relative">
        <button onclick="closeImageModal()" class="modal-close" style="position:absolute;top:-40px;right:0;width:36px;height:36px;border-radius:50%;background:var(--color-surface);border:1px solid var(--color-border);color:var(--color-text);display:flex;align-items:center;justify-content:center;cursor:pointer;z-index:10">
            <i data-lucide="x" width="20" height="20"></i>
        </button>
        <img id="modalImage" src="" alt="" style="max-width:100%;max-height:90vh;object-fit:contain;border-radius:var(--radius-lg);box-shadow:var(--shadow-lg)">
        <div class="modal-footer" style="display:flex;justify-content:space-between;align-items:center;margin-top:var(--space-4);padding:0 var(--space-2);color:var(--color-text-muted);font-size:var(--text-sm)">
            <span id="modalImageName"></span>
            <a id="modalDownloadBtn" href="#" download class="btn btn-primary" style="padding:var(--space-2) var(--space-4);font-size:var(--text-sm)">
                <i data-lucide="download" width="16" height="16"></i> Herunterladen
            </a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    lucide.createIcons();
    
    // Image preview modal
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    const modalName = document.getElementById('modalImageName');
    const modalDownload = document.getElementById('modalDownloadBtn');
    
    document.querySelectorAll('.image-preview').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const url = link.dataset.url;
            const name = link.dataset.name;
            modalImg.src = url;
            modalName.textContent = name;
            modalDownload.href = url;
            modalDownload.setAttribute('download', name);
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            lucide.createIcons();
        });
    });
    
    window.closeImageModal = () => {
        modal.style.display = 'none';
        modalImg.src = '';
        document.body.style.overflow = '';
    };
    
    // Close on Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.style.display === 'flex') {
            closeImageModal();
        }
    });
});

function openDeleteTicketModal() {
    document.getElementById('deleteTicketModal')?.classList.add('open');
}

function closeDeleteTicketModal() {
    document.getElementById('deleteTicketModal')?.classList.remove('open');
}

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeDeleteTicketModal();
    }
});
</script>
@endsection
