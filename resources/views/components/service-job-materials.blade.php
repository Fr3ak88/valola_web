<div class="card" style="margin-top:var(--space-6)">
    <div class="card-header"><div class="card-title">Material</div></div>
    <div class="card-body">
        @if($job->isBillingLocked())
            <div class="alert alert-warning">Dieser Job ist für die Abrechnung reserviert. Material kann nicht mehr geändert werden.</div>
        @else
            <form method="POST" action="{{ $jobType === 'maintenance' ? route('maintenance.materials.store', $job) : route('field-service.materials.store', $job) }}" data-offline-queue>
                @csrf
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(9rem,1fr));gap:var(--space-3)">
                    <div class="field"><label>Artikel</label><select class="inp" name="product_id"><option value="">Freie Position</option>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach</select></div>
                    <div class="field"><label>Beschreibung</label><input class="inp" name="description"></div>
                    <div class="field"><label>Menge</label><input class="inp" type="number" step="0.01" min="0.01" name="quantity" required></div>
                    <div class="field"><label>Einheit</label><input class="inp" name="unit" value="stk"></div>
                    <div class="field"><label>Einzelpreis</label><input class="inp" type="number" step="0.01" min="0" name="unit_price"></div>
                </div>
                <button class="btn btn-secondary btn-sm" style="margin-top:var(--space-3)">Material hinzufügen</button>
            </form>
        @endif
        @forelse($job->materials as $material)
            <div style="display:flex;gap:var(--space-3);padding:var(--space-3) 0;border-top:1px solid var(--color-border);margin-top:var(--space-3)">
                <div>{{ $material->quantity }} {{ $material->unit }} {{ $material->description }} · {{ number_format($material->unit_price, 2, ',', '.') }} €</div>
                @unless($job->isBillingLocked())<form method="POST" action="{{ route('service-job-materials.destroy', $material) }}" style="margin-left:auto">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm">Entfernen</button></form>@endunless
            </div>
        @empty
            <p class="text-muted">Kein Material erfasst.</p>
        @endforelse
    </div>
</div>
