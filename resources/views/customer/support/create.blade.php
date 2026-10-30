@extends('layouts.customer')

@section('title', __('support.new_ticket'))

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ __('support.new_ticket') }}</div><div class="page-subtitle">{{ __('support.request') }}</div>
    </div>
    <a href="{{ route('customer.support.index') }}" class="btn btn-secondary">
        <i data-lucide="arrow-left" width="16" height="16"></i> {{ __('support.back') }}
    </a>
</div>

<div class="card" style="max-width: 48rem; margin: 0 auto">
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-error">
                <i data-lucide="alert-circle" width="18" height="18" class="alert-icon"></i>
                <div>
                    <div class="alert-title">{{ __('crm.validation_errors') }}</div>
                    <ul class="list-disc list-inside mt-1 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('customer.support.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="field" style="margin-bottom: var(--space-4)">
                <label>{{ __('support.subject') }} <span class="req">*</span></label>
                <input id="support-subject" type="text" name="subject" class="inp" placeholder="{{ __('support.problem_description') }}" value="{{ old('subject') }}" required autocomplete="off">
            </div>

            <aside id="kb-suggestions" class="kb-suggestions" hidden aria-live="polite"></aside>

            <div class="form-grid" style="margin-bottom: var(--space-4)">
                <div class="field">
                    <label>{{ __('support.category') }} <span class="req">*</span></label>
                    <select name="category" class="inp" required>
                        <option value="general" {{ old('category') === 'general' ? 'selected' : '' }}>{{ __('support.general') }}</option>
                        <option value="technical" {{ old('category') === 'technical' ? 'selected' : '' }}>{{ __('support.technical') }}</option>
                        <option value="billing" {{ old('category') === 'billing' ? 'selected' : '' }}>{{ __('support.billing') }}</option>
                        <option value="other" {{ old('category') === 'other' ? 'selected' : '' }}>{{ __('support.other') }}</option>
                    </select>
                </div>
                <div class="field">
                    <label>{{ __('support.priority') }}</label>
                    <select name="priority" class="inp">
                        <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>{{ __('support.low') }}</option>
                        <option value="medium" {{ old('priority', 'medium') === 'medium' ? 'selected' : '' }}>{{ __('support.medium') }}</option>
                        <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>{{ __('support.high') }}</option>
                    </select>
                </div>
            </div>

            <div class="field" style="margin-bottom: var(--space-4)">
                <label>{{ __('support.message') }} <span class="req">*</span></label>
                <textarea name="message" class="inp" rows="6" placeholder="{{ __('support.describe_request') }}" required>{{ old('message') }}</textarea>
            </div>

            <div class="field" style="margin-bottom: var(--space-4)">
                <label>{{ __('support.attachments') }}</label>
                <input type="file" name="attachments[]" class="inp" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.gif,.txt,.csv,.zip">
                <div class="field-hint">{{ __('support.multiple_files') }}</div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%">
                <i data-lucide="send" width="16" height="16"></i> {{ __('support.create_ticket') }}
            </button>
        </form>
    </div>
</div>
<script>
(() => {
    const subject = document.getElementById('support-subject');
    const suggestions = document.getElementById('kb-suggestions');
    let timer;
    let controller;

    subject.addEventListener('input', () => {
        window.clearTimeout(timer);
        const query = subject.value.trim();
        if (query.length < 4) {
            suggestions.hidden = true;
            suggestions.replaceChildren();
            return;
        }

        timer = window.setTimeout(async () => {
            controller?.abort();
            controller = new AbortController();
            try {
                const response = await fetch(`{{ route('customer.knowledge-base.suggestions') }}?q=${encodeURIComponent(query)}`, {signal: controller.signal});
                if (!response.ok) throw new Error('Suggestion request failed.');
                const articles = await response.json();
                suggestions.replaceChildren();
                if (!articles.length) {
                    suggestions.hidden = true;
                    return;
                }

                const title = document.createElement('div');
                title.className = 'kb-suggestions-title';
                title.textContent = 'Hilft Ihnen einer dieser Artikel vielleicht schon weiter?';
                suggestions.append(title);
                articles.forEach(article => {
                    const link = document.createElement('a');
                    link.className = 'kb-suggestion';
                    link.href = article.url;
                    const heading = document.createElement('strong');
                    heading.textContent = article.title;
                    const excerpt = document.createElement('span');
                    excerpt.textContent = article.excerpt;
                    link.append(heading, excerpt);
                    suggestions.append(link);
                });
                suggestions.hidden = false;
            } catch (error) {
                if (error.name !== 'AbortError') suggestions.hidden = true;
            }
        }, 300);
    });
})();
</script>
@endsection
