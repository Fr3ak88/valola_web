<form method="POST" action="{{ $action }}" class="card" style="max-width:52rem">
    @csrf
    @if($method !== 'POST') @method($method) @endif
    <div class="field"><label for="title">Titel <span class="req">*</span></label><input class="inp" id="title" name="title" value="{{ old('title', $article->title ?? '') }}" required></div>
    <div class="field"><label for="product_id">Produkt</label><select class="inp" id="product_id" name="product_id"><option value="">Keinem Produkt zuordnen</option>@foreach($products as $product)<option value="{{ $product->id }}" @selected(old('product_id', $article->product_id ?? '') == $product->id)>{{ $product->name }}</option>@endforeach</select></div>
    <div class="field"><label for="content">Inhalt <span class="req">*</span></label><textarea class="inp" id="content" name="content" rows="16" required>{{ old('content', $article->content ?? '') }}</textarea><div class="field-hint">Der Inhalt wird als Klartext ausgegeben.</div></div>
    <label class="kb-checkbox"><input type="hidden" name="is_public" value="0"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', $article->is_public ?? true))> Für Kunden im Portal sichtbar</label>
    <label class="kb-checkbox"><input type="hidden" name="is_published" value="0"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $article->is_published ?? false))> Veröffentlichen</label>
    @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
    <div style="display:flex;gap:var(--space-3);margin-top:var(--space-6)"><button class="btn btn-primary" type="submit">Speichern</button><a class="btn btn-secondary" href="{{ route('knowledge-base.index') }}">Abbrechen</a></div>
</form>
