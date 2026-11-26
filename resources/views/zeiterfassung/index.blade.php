@extends('layouts.app')

@section('title', __('time.title'))

@section('content')
<div class="page-header">
    <div class="page-title">{{ __('time.title') }}</div>
    <div class="page-subtitle">{{ __('time.subtitle') }}</div>
</div>

<div class="card" style="margin-bottom:var(--space-6)">
    <div class="card-title"><i data-lucide="timer" width="16" height="16"></i> {{ __('time.general') }}</div>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:var(--space-5);flex-wrap:wrap">
        <div id="timer-display" style="font-family:var(--font-mono);font-size:clamp(2rem,6vw,3.5rem);font-weight:600;letter-spacing:-.05em">00:00:00</div>
        <div style="display:flex;gap:var(--space-3);flex-wrap:wrap">
            <button type="button" id="timer-start" class="btn btn-primary"><i data-lucide="play" width="16" height="16"></i> Start</button>
            <button type="button" id="timer-pause" class="btn btn-secondary" disabled><i data-lucide="pause" width="16" height="16"></i> Pause</button>
            <button type="button" id="timer-stop" class="btn btn-secondary" disabled><i data-lucide="square" width="16" height="16"></i> Stop</button>
        </div>
    </div>
    <div style="margin-top:var(--space-3);font-size:var(--text-sm);color:var(--color-text-muted)">Mit „Stop“ wird die gemessene Zeit automatisch als allgemeine Buchung gespeichert.</div>
    <form id="timer-form" method="POST" action="{{ route('zeiterfassung.store') }}" data-offline-queue>
        @csrf
        <input type="hidden" name="entry_date" value="{{ now()->format('Y-m-d') }}">
        <input type="hidden" name="minutes" id="timer-minutes">
    </form>
</div>

<div class="card">
    <div class="card-title"><i data-lucide="clock-3" width="16" height="16"></i> {{ __('time.book_time') }}</div>
    <form method="POST" action="{{ route('zeiterfassung.store') }}" data-offline-queue>
        @csrf
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:var(--space-4)">
            <div class="field">
                <label for="entry_date">{{ __('time.date') }}</label>
                <input type="date" id="entry_date" name="entry_date" class="inp" value="{{ old('entry_date', now()->format('Y-m-d')) }}" required>
            </div>
            <div class="field">
                <label for="minutes">{{ __('time.duration') }}</label>
                <input type="number" id="minutes" name="minutes" class="inp" min="1" max="1440" value="{{ old('minutes') }}" placeholder="z.B. 30" required>
            </div>
            <div class="field">
                <label for="support_ticket_id">Support-Ticket</label>
                <select id="support_ticket_id" name="support_ticket_id" class="inp">
                    <option value="">{{ __('time.no_ticket') }}</option>
                    @foreach($tickets as $ticket)
                        <option value="{{ $ticket->id }}" @selected((int) old('support_ticket_id') === $ticket->id)>#{{ $ticket->id }} {{ $ticket->subject }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="project_id">Projekt</label>
                <select id="project_id" name="project_id" class="inp">
                    <option value="">{{ __('time.no_project') }}</option>
                    @foreach($projects as $project)
                        <option value="{{ $project->id }}" @selected((int) old('project_id') === $project->id)>{{ $project->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="position:relative" id="customerSearchWrap">
                <label for="customerSearch">Kunde suchen</label>
                <div style="position:relative">
                    <input type="text" id="customerSearch" class="inp" placeholder="Name, Firma oder E-Mail eingeben..." autocomplete="off" style="padding-left:var(--space-10)" value="{{ old('customer_id') ? $customers->firstWhere('id', (int) old('customer_id'))?->company ?? $customers->firstWhere('id', (int) old('customer_id'))?->name : '' }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="position:absolute;left:var(--space-3);top:50%;transform:translateY(-50%);color:var(--color-text-faint);pointer-events:none"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <button type="button" id="customerClear" style="{{ old('customer_id') ? '' : 'display:none' }};position:absolute;right:var(--space-3);top:50%;transform:translateY(-50%);color:var(--color-text-faint);padding:var(--space-1);border-radius:var(--radius-sm)" title="Auswahl aufheben">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <input type="hidden" name="customer_id" id="customerId" value="{{ old('customer_id') }}">
                <div id="customerDropdown" style="display:none;position:absolute;top:100%;left:0;right:0;z-index:50;margin-top:var(--space-1);background:var(--color-surface-2);border:1.5px solid var(--color-border);border-radius:var(--radius-lg);box-shadow:var(--shadow-lg);max-height:260px;overflow-y:auto"></div>
            </div>
        </div>
        <div class="field">
            <label for="description">{{ __('time.description') }}</label>
            <textarea id="description" name="description" class="inp" rows="3" placeholder="Woran hast du gearbeitet?">{{ old('description') }}</textarea>
        </div>
        @if($errors->any())
            <div class="field-error" style="margin-bottom:var(--space-4)">{{ $errors->first() }}</div>
        @endif
        <button type="submit" class="btn btn-primary"><i data-lucide="save" width="16" height="16"></i> {{ __('time.save') }}</button>
    </form>
</div>

<div class="card" style="margin-top:var(--space-6)">
    <div class="card-title"><i data-lucide="history" width="16" height="16"></i> {{ __('time.entries') }}</div>
    @php
        $sortLinks = [];
        foreach (['entry_date', 'minutes', 'assignment', 'company', 'author_name'] as $field) {
            $active = $sort === $field;
            $sortLinks[$field] = [
                'url' => route('zeiterfassung.index', array_merge(request()->only('search'), ['sort' => $field, 'direction' => $active && $direction === 'asc' ? 'desc' : 'asc'])),
                'active' => $active,
                'direction' => $active ? $direction : null,
            ];
        }
    @endphp
    <form method="GET" action="{{ route('zeiterfassung.index') }}" style="display:flex;gap:var(--space-2);margin-bottom:var(--space-4);flex-wrap:wrap">
        @if(request('sort'))
            <input type="hidden" name="sort" value="{{ request('sort') }}">
            <input type="hidden" name="direction" value="{{ request('direction') }}">
        @endif
        <input type="text" name="search" class="inp" placeholder="Erfasser, Firma oder Support-Ticket suchen..." value="{{ request('search') }}" style="width:min(100%,360px)">
        <button type="submit" class="btn btn-secondary btn-sm">Suchen</button>
        @if(request('search') || request('sort'))
            <a href="{{ route('zeiterfassung.index') }}" class="btn btn-ghost btn-sm">Zurücksetzen</a>
        @endif
    </form>
    @if($entries->isEmpty())
        <div style="text-align:center;padding:var(--space-8) 0;color:var(--color-text-faint)">{{ request('search') ? 'Keine passenden Zeitbuchungen gefunden.' : __('time.no_entries') }}</div>
    @else
        <div class="overview-header">
            <div class="overview-row mobile-stack" style="grid-template-columns:1fr 1fr 2fr 1.5fr 1fr auto">
                <span>
                    <a href="{{ $sortLinks['entry_date']['url'] }}" class="sort-link {{ $sortLinks['entry_date']['active'] ? 'active' : '' }}">
                        Datum @if($sortLinks['entry_date']['active'])<span class="sort-arrow">{{ $sortLinks['entry_date']['direction'] === 'asc' ? '▲' : '▼' }}</span>@endif
                    </a>
                </span>
                <span>
                    <a href="{{ $sortLinks['minutes']['url'] }}" class="sort-link {{ $sortLinks['minutes']['active'] ? 'active' : '' }}">
                        Dauer @if($sortLinks['minutes']['active'])<span class="sort-arrow">{{ $sortLinks['minutes']['direction'] === 'asc' ? '▲' : '▼' }}</span>@endif
                    </a>
                </span>
                <span>
                    <a href="{{ $sortLinks['assignment']['url'] }}" class="sort-link {{ $sortLinks['assignment']['active'] ? 'active' : '' }}">
                        Zuordnung @if($sortLinks['assignment']['active'])<span class="sort-arrow">{{ $sortLinks['assignment']['direction'] === 'asc' ? '▲' : '▼' }}</span>@endif
                    </a>
                </span>
                <span>
                    <a href="{{ $sortLinks['company']['url'] }}" class="sort-link {{ $sortLinks['company']['active'] ? 'active' : '' }}">
                        Firma @if($sortLinks['company']['active'])<span class="sort-arrow">{{ $sortLinks['company']['direction'] === 'asc' ? '▲' : '▼' }}</span>@endif
                    </a>
                </span>
                <span>
                    <a href="{{ $sortLinks['author_name']['url'] }}" class="sort-link {{ $sortLinks['author_name']['active'] ? 'active' : '' }}">
                        Erfasser @if($sortLinks['author_name']['active'])<span class="sort-arrow">{{ $sortLinks['author_name']['direction'] === 'asc' ? '▲' : '▼' }}</span>@endif
                    </a>
                </span>
                <span></span>
            </div>
        </div>
        @foreach($entries as $entry)
            <div class="overview-row mobile-stack" style="grid-template-columns:1fr 1fr 2fr 1.5fr 1fr auto">
                <span>{{ $entry->entry_date->format('d.m.Y') }}</span>
                <span>{{ intdiv($entry->minutes, 60) }}:{{ str_pad((string) ($entry->minutes % 60), 2, '0', STR_PAD_LEFT) }} Std.</span>
                <span>
                    @if($entry->support_ticket_id)<div>Ticket #{{ $entry->support_ticket_id }}{{ $entry->supportTicket ? ': '.$entry->supportTicket->subject : '' }}</div>@endif
                    @if($entry->project_id)<div>Projekt: {{ $entry->project?->name ?? '#'.$entry->project_id }}</div>@endif
                    @if($entry->customer_id)<div>Kunde: {{ $entry->customer?->company ?? $entry->customer?->name ?? 'Gelöschter Kunde' }}</div>@endif
                    @if(!$entry->support_ticket_id && !$entry->project_id && !$entry->customer_id)<div>Allgemeine Erfassung</div>@endif
                    @if($entry->description)<small style="color:var(--color-text-muted)">{{ \Illuminate\Support\Str::limit($entry->description, 80) }}</small>@endif
                </span>
                <span>{{ $entry->customer?->company ?? $entry->supportTicket?->customer?->company ?? '—' }}</span>
                <span>{{ $entry->author_name }}</span>
                <span>
                    @if(auth()->user()->canManageUsers() || $entry->user_id === auth()->id())
                        <form method="POST" action="{{ route('zeiterfassung.destroy', $entry->id) }}" onsubmit="return confirm('{{ __('time.confirm_delete') }}')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-ghost">{{ __('time.delete') }}</button>
                        </form>
                    @endif
                </span>
            </div>
        @endforeach
        <div style="margin-top:var(--space-4)">{{ $entries->links() }}</div>
    @endif
</div>

<style>
.sort-link{text-decoration:none;color:inherit;display:inline-flex;align-items:center;gap:2px}
.sort-link:hover{color:var(--color-primary)}
.sort-link.active{color:var(--color-primary)}
.sort-arrow{font-size:9px}
</style>
@endsection

@push('scripts')
<script>
(() => {
    const display = document.getElementById('timer-display');
    const startButton = document.getElementById('timer-start');
    const pauseButton = document.getElementById('timer-pause');
    const stopButton = document.getElementById('timer-stop');
    const minutesInput = document.getElementById('timer-minutes');
    const form = document.getElementById('timer-form');
    const customers = @json($customers);
    const customerSearch = document.getElementById('customerSearch');
    const customerDropdown = document.getElementById('customerDropdown');
    const customerId = document.getElementById('customerId');
    const customerClear = document.getElementById('customerClear');
    let activeCustomerIndex = -1;
    let elapsedSeconds = 0;
    let startedAt = null;
    let interval = null;
    const timerStorageKey = 'valola-general-timer';

    try {
        const savedTimer = JSON.parse(localStorage.getItem(timerStorageKey));
        if (savedTimer) {
            elapsedSeconds = savedTimer.elapsedSeconds || 0;
            startedAt = savedTimer.startedAt;
            if (startedAt) interval = window.setInterval(render, 250);
            startButton.disabled = Boolean(startedAt);
            pauseButton.disabled = !startedAt;
            stopButton.disabled = false;
        }
    } catch {}

    const saveTimer = () => localStorage.setItem(timerStorageKey, JSON.stringify({elapsedSeconds, startedAt}));

    const currentSeconds = () => elapsedSeconds + (startedAt ? (Date.now() - startedAt) / 1000 : 0);
    const render = () => {
        const seconds = Math.floor(currentSeconds());
        const hours = String(Math.floor(seconds / 3600)).padStart(2, '0');
        const minutes = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
        const remainingSeconds = String(seconds % 60).padStart(2, '0');
        display.textContent = `${hours}:${minutes}:${remainingSeconds}`;
    };
    const start = () => {
        if (startedAt) return;
        startedAt = Date.now();
        interval = window.setInterval(render, 250);
        saveTimer();
        startButton.disabled = true;
        pauseButton.disabled = false;
        stopButton.disabled = false;
    };
    const pause = () => {
        elapsedSeconds = currentSeconds();
        startedAt = null;
        window.clearInterval(interval);
        interval = null;
        saveTimer();
        render();
        startButton.disabled = false;
        startButton.innerHTML = '<i data-lucide="play" width="16" height="16"></i> Fortsetzen';
        pauseButton.disabled = true;
        lucide.createIcons();
    };

    startButton.addEventListener('click', start);
    pauseButton.addEventListener('click', pause);
    stopButton.addEventListener('click', () => {
        if (startedAt) pause();
        minutesInput.value = Math.max(1, Math.ceil(elapsedSeconds / 60));
        localStorage.removeItem(timerStorageKey);
        form.requestSubmit();
    });

    const matchingCustomers = (query) => {
        const q = query.toLowerCase().trim();
        return customers.filter(customer =>
            (customer.name && customer.name.toLowerCase().includes(q)) ||
            (customer.company && customer.company.toLowerCase().includes(q)) ||
            (customer.email && customer.email.toLowerCase().includes(q))
        ).slice(0, 10);
    };

    const renderCustomerDropdown = (query) => {
        if (!query.trim()) {
            customerDropdown.style.display = 'none';
            return;
        }

        const matches = matchingCustomers(query);
        if (!matches.length) {
            customerDropdown.innerHTML = '<div style="padding:var(--space-3) var(--space-4);font-size:var(--text-sm);color:var(--color-text-faint)">Keine Treffer</div>';
        } else {
            customerDropdown.innerHTML = matches.map((customer, index) => {
                const label = customer.company ? (customer.name ? `${customer.name} · ${customer.company}` : customer.company) : (customer.name || customer.email || 'Unbekannt');
                const sub = [customer.email, [customer.zip, customer.city].filter(Boolean).join(' ')].filter(Boolean).join(' · ');
                return `<div class="customer-result" data-index="${index}" style="padding:var(--space-3) var(--space-4);cursor:pointer;border-bottom:1px solid var(--color-divider);transition:background var(--transition)"><div style="font-size:var(--text-sm);font-weight:500;color:var(--color-text)">${label}</div>${sub ? `<div style="font-size:var(--text-xs);color:var(--color-text-muted);margin-top:2px">${sub}</div>` : ''}</div>`;
            }).join('');
        }

        customerDropdown.style.display = 'block';
        activeCustomerIndex = -1;
    };

    const selectCustomer = (customer) => {
        customerSearch.value = customer.company || customer.name || '';
        customerId.value = customer.id;
        customerClear.style.display = 'flex';
        customerDropdown.style.display = 'none';
    };

    customerSearch.addEventListener('input', () => {
        customerId.value = '';
        customerClear.style.display = 'none';
        renderCustomerDropdown(customerSearch.value);
    });

    customerSearch.addEventListener('keydown', (event) => {
        const items = customerDropdown.querySelectorAll('.customer-result');
        if (!items.length) return;

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            activeCustomerIndex = Math.min(activeCustomerIndex + 1, items.length - 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            activeCustomerIndex = Math.max(activeCustomerIndex - 1, 0);
        } else if (event.key === 'Enter' && activeCustomerIndex >= 0) {
            event.preventDefault();
            items[activeCustomerIndex].click();
        } else if (event.key === 'Escape') {
            customerDropdown.style.display = 'none';
        }

        items.forEach((item, index) => item.style.background = index === activeCustomerIndex ? 'var(--color-surface-offset)' : '');
    });

    customerDropdown.addEventListener('click', (event) => {
        const item = event.target.closest('.customer-result');
        if (item) selectCustomer(matchingCustomers(customerSearch.value)[Number(item.dataset.index)]);
    });

    customerClear.addEventListener('click', () => {
        customerSearch.value = '';
        customerId.value = '';
        customerClear.style.display = 'none';
        customerSearch.focus();
    });

    document.addEventListener('click', (event) => {
        if (!document.getElementById('customerSearchWrap').contains(event.target)) customerDropdown.style.display = 'none';
    });
})();
</script>
@endpush
