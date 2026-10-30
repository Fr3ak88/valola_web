<?php

namespace App\Models\Billing;

use App\Models\Crm\Customer;

use App\Traits\BelongsToTenant;
use App\Traits\AliasesLegacyBillingAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RechnungAuftrag extends Model
{
    use BelongsToTenant, AliasesLegacyBillingAttributes;
    protected $table = 'orders';

    protected function legacyBillingAttributeAliases(): array
    {
        return ['auftragsnummer' => 'order_number', 'bezeichnung' => 'description', 'kunde_name' => 'customer_name', 'kunde_firma' => 'customer_company', 'kunde_email' => 'customer_email', 'kunde_strasse' => 'customer_street', 'kunde_plz' => 'customer_zip', 'kunde_ort' => 'customer_city', 'kunde_land' => 'customer_country', 'kunde_steuernummer' => 'customer_tax_number', 'typ' => 'type', 'intervall' => 'interval', 'faelligkeit_tage' => 'due_days', 'steuersatz' => 'tax_rate', 'notizen' => 'notes', 'startdatum' => 'start_date', 'enddatum' => 'end_date', 'naechste_erstellung' => 'next_generation', 'letzte_erstellung' => 'last_generated', 'erstellt_count' => 'generated_count', 'aktiv' => 'active', 'ist_kleinunternehmer' => 'is_small_business'];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (RechnungAuftrag $model) {
            if (empty($model->auftragsnummer)) {
                $model->auftragsnummer = self::naechsteAuftragsnummer();
            }
        });
    }

    public static function naechsteAuftragsnummer(): string
    {
        $year = date('Y');
        $prefix = 'AF-' . $year . '-';
        $last = self::where('order_number', 'like', $prefix . '%')
            ->orderByDesc('order_number')
            ->value('order_number');

        if ($last) {
            $next = (int) substr($last, -4) + 1;
        } else {
            $next = 1;
        }

        return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    const TYP_EINMALIG       = 'einmalig';
    const TYP_WIEDERKEHREND  = 'wiederkehrend';

    const TYPEN = [
        self::TYP_EINMALIG      => 'billing.one_time',
        self::TYP_WIEDERKEHREND => 'billing.recurring',
    ];

    const INTERVALL_WOECHENTLICH  = 'woechentlich';
    const INTERVALL_MONATLICH     = 'monatlich';
    const INTERVALL_VIERTELJAHR  = 'vierteljaehrlich';
    const INTERVALL_JAEHRLICH    = 'jaehrlich';

    const INTERVALLE = [
        self::INTERVALL_WOECHENTLICH  => 'billing.weekly',
        self::INTERVALL_MONATLICH     => 'billing.monthly',
        self::INTERVALL_VIERTELJAHR  => 'billing.quarterly',
        self::INTERVALL_JAEHRLICH    => 'billing.yearly',
    ];

    protected $fillable = [
        'tenant_id',
        'external_id',
        'auftragsnummer',
        'bezeichnung',
        'typ',
        'customer_id',
        'kunde_name',
        'kunde_firma',
        'kunde_email',
        'kunde_strasse',
        'kunde_plz',
        'kunde_ort',
        'kunde_land',
        'kunde_steuernummer',
        'intervall',
        'faelligkeit_tage',
        'steuersatz',
        'notizen',
        'startdatum',
        'enddatum',
        'naechste_erstellung',
        'letzte_erstellung',
        'erstellt_count',
        'aktiv',
        'ist_kleinunternehmer',
    ];

    protected $casts = [
        'start_date'          => 'date',
        'end_date'            => 'date',
        'next_generation'     => 'date',
        'last_generated'      => 'date',
        'tax_rate'            => 'decimal:2',
        'active'              => 'boolean',
        'is_small_business'   => 'boolean',
    ];

    // ── Beziehungen ──────────────────────────────────────────

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(RechnungAuftragPosition::class, 'order_id')->orderBy('position');
    }

    public function rechnungen(): HasMany
    {
        return $this->hasMany(Rechnung::class, 'order_id');
    }

    // ── Logik ────────────────────────────────────────────────

    public function isEinmalig(): bool
    {
        return $this->typ === self::TYP_EINMALIG;
    }

    public function isWiederkehrend(): bool
    {
        return $this->typ === self::TYP_WIEDERKEHREND;
    }

    public function intervallLabel(): string
    {
        return isset(self::INTERVALLE[$this->intervall]) ? __(self::INTERVALLE[$this->intervall]) : $this->intervall ?? '';
    }

    public function isFaelig(): bool
    {
        return $this->aktiv
            && !$this->isAbgelaufen()
            && $this->naechste_erstellung->lte(now());
    }

    public function isAbgelaufen(): bool
    {
        return $this->enddatum && $this->enddatum->isPast();
    }

    public function statusLabel(): string
    {
        if ($this->isEinmalig()) {
            return __('billing.created');
        }

        if ($this->isAbgelaufen()) {
            return __('billing.expired');
        }

        return $this->aktiv ? __('billing.active') : __('billing.paused');
    }

    public function statusClass(): string
    {
        if ($this->isEinmalig()) {
            return 'status-info';
        }

        if ($this->isAbgelaufen()) {
            return 'status-pending';
        }

        return $this->aktiv ? 'status-ok' : 'status-warn';
    }

    public function naechsteErstellungBerechnen(): \Carbon\Carbon
    {
        return match($this->intervall) {
            self::INTERVALL_WOECHENTLICH  => $this->naechste_erstellung->copy()->addWeek(),
            self::INTERVALL_MONATLICH     => $this->naechste_erstellung->copy()->addMonth(),
            self::INTERVALL_VIERTELJAHR  => $this->naechste_erstellung->copy()->addMonths(3),
            self::INTERVALL_JAEHRLICH    => $this->naechste_erstellung->copy()->addYear(),
            default => $this->naechste_erstellung->copy()->addMonth(),
        };
    }

    public function monatlicherBetrag(): float
    {
        $brutto = $this->positions->sum(fn($p) => $p->menge * $p->einzelpreis * (1 - $p->rabatt / 100) * (1 + $p->steuersatz / 100));
        return match($this->intervall) {
            self::INTERVALL_WOECHENTLICH  => $brutto * 4.33,
            self::INTERVALL_MONATLICH     => $brutto,
            self::INTERVALL_VIERTELJAHR  => $brutto / 3,
            self::INTERVALL_JAEHRLICH    => $brutto / 12,
        };
    }

    // ── Summen berechnen ─────────────────────────────────────

    public function nettobetrag(): float
    {
        return round($this->positions->sum(fn($p) => $p->menge * $p->einzelpreis * (1 - $p->rabatt / 100)), 2);
    }

    public function steuerbetrag(): float
    {
        return round($this->positions->sum(fn($p) => $p->menge * $p->einzelpreis * (1 - $p->rabatt / 100) * $p->steuersatz / 100), 2);
    }

    public function bruttobetrag(): float
    {
        return $this->nettobetrag() + $this->steuerbetrag();
    }

    public function steuerAufschluesselung(): array
    {
        $gruppen = [];

        foreach ($this->positions as $pos) {
            $satz = (float) $pos->steuersatz;
            $netto = round((float) $pos->menge * (float) $pos->einzelpreis * (1 - (float) $pos->rabatt / 100), 2);

            if (!isset($gruppen[$satz])) {
                $gruppen[$satz] = [
                    'satz'   => $satz,
                    'netto'  => 0.0,
                    'steuer' => 0.0,
                ];
            }

            $gruppen[$satz]['netto']  += $netto;
            $gruppen[$satz]['steuer'] += round($netto * $satz / 100, 2);
        }

        ksort($gruppen);

        return array_values($gruppen);
    }

    // ── Rechnung erstellen ───────────────────────────────────

    public function erstelleRechnung(): ?Rechnung
    {
        $this->loadMissing('positions.produkt');
        $cycleKey = ($this->naechste_erstellung ?? now())->toDateString();
        app(\App\Services\Billing\OrderServiceActionService::class)->createForOrder($this, $cycleKey);

        $billablePositions = $this->positions->filter(fn ($position) => ! $position->produkt?->service_action);
        if ($billablePositions->isEmpty()) {
            $this->advanceGeneration();

            return null;
        }

        $rechnung = Rechnung::create([
            'rechnung_auftrag_id' => $this->id,
            'customer_id'         => $this->customer_id,
            'kunde_name'        => $this->kunde_name,
            'kunde_firma'       => $this->kunde_firma,
            'kunde_email'       => $this->kunde_email,
            'kunde_strasse'     => $this->kunde_strasse,
            'kunde_plz'         => $this->kunde_plz,
            'kunde_ort'         => $this->kunde_ort,
            'kunde_land'        => $this->kunde_land ?? 'DE',
            'kunde_steuernummer'=> $this->kunde_steuernummer,
            'datum'             => now()->toDateString(),
            'faelligkeitsdatum' => now()->addDays((int) $this->faelligkeit_tage)->toDateString(),
            'leistungsdatum'    => now()->toDateString(),
            'steuersatz'        => $this->steuersatz,
            'ist_kleinunternehmer' => $this->ist_kleinunternehmer,
            'notizen'           => $this->notizen,
            'intern_ref'        => $this->bezeichnung,
        ]);

        foreach ($billablePositions as $pos) {
            $netto = round($pos->menge * $pos->einzelpreis * (1 - $pos->rabatt / 100), 2);
            $rechnung->positions()->create([
                'position'     => $pos->position,
                'beschreibung' => $pos->beschreibung,
                'menge'        => $pos->menge,
                'einheit'      => $pos->einheit,
                'einzelpreis'  => $pos->einzelpreis,
                'nettobetrag'  => $netto,
                'steuersatz'   => $this->ist_kleinunternehmer ? 0 : $pos->steuersatz,
                'rabatt'       => $pos->rabatt,
                'notizen'      => $pos->notizen,
            ]);
        }

        $rechnung->recalculate();

        $this->advanceGeneration();

        return $rechnung;
    }

    private function advanceGeneration(): void
    {
        if ($this->isEinmalig()) {
            $this->update([
                'aktiv'             => false,
                'letzte_erstellung' => now()->toDateString(),
                'erstellt_count'    => $this->erstellt_count + 1,
            ]);
        } else {
            $this->update([
                'letzte_erstellung'   => now()->toDateString(),
                'naechste_erstellung' => $this->naechsteErstellungBerechnen()->toDateString(),
                'erstellt_count'      => $this->erstellt_count + 1,
            ]);
        }

    }
}
