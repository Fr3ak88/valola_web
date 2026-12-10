<?php

namespace App\Models\Billing;

use App\Models\Crm\Customer;

use App\Traits\BelongsToTenant;
use App\Traits\AliasesLegacyBillingAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rechnung extends Model
{
    use BelongsToTenant, AliasesLegacyBillingAttributes;
    protected $table = 'invoices';

    protected function legacyBillingAttributeAliases(): array
    {
        return [
            'rechnungsnummer' => 'invoice_number', 'rechnung_auftrag_id' => 'order_id',
            'kunde_name' => 'customer_name', 'kunde_firma' => 'customer_company', 'kunde_email' => 'customer_email', 'kunde_strasse' => 'customer_street', 'kunde_plz' => 'customer_zip', 'kunde_ort' => 'customer_city', 'kunde_land' => 'customer_country', 'kunde_steuernummer' => 'customer_tax_number',
            'datum' => 'date', 'faelligkeitsdatum' => 'due_date', 'leistungsdatum' => 'service_date', 'bezahldatum' => 'paid_at', 'mahnungen_count' => 'reminders_count', 'last_mahnung_at' => 'last_reminder_at', 'mahnung_notizen' => 'reminder_notes', 'waehrung' => 'currency', 'nettobetrag' => 'net_amount', 'steuerbetrag' => 'tax_amount', 'bruttobetrag' => 'gross_amount', 'steuersatz' => 'tax_rate', 'steuernummer' => 'tax_number', 'notizen' => 'notes', 'storno_von_id' => 'cancellation_of_id', 'storno_pdf_path' => 'cancellation_pdf_path', 'ist_storno' => 'is_cancellation', 'ist_kleinunternehmer' => 'is_small_business',
        ];
    }

    const STATUS_DRAFT      = 'draft';
    const STATUS_BESTAETIGT = 'bestaetigt';
    const STATUS_VERSENDET  = 'versendet';
    const STATUS_BEZAHLT    = 'bezahlt';
    const STATUS_UEBERFAELLIG = 'ueberfaellig';
    const STATUS_STORNIERT  = 'storniert';
    const STATUS_DELIVERY_FAILED = 'delivery_failed';

    const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_BESTAETIGT,
        self::STATUS_VERSENDET,
        self::STATUS_BEZAHLT,
        self::STATUS_UEBERFAELLIG,
        self::STATUS_STORNIERT,
        self::STATUS_DELIVERY_FAILED,
    ];

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'rechnungsnummer',
        'rechnung_auftrag_id',
        'kunde_name',
        'kunde_firma',
        'kunde_email',
        'kunde_strasse',
        'kunde_plz',
        'kunde_ort',
        'kunde_land',
        'kunde_steuernummer',
        'datum',
        'faelligkeitsdatum',
        'leistungsdatum',
        'status',
        'bezahldatum',
        'mollie_payment_id',
        'mahnungen_count',
        'last_mahnung_at',
        'mahnung_notizen',
        'waehrung',
        'nettobetrag',
        'steuerbetrag',
        'bruttobetrag',
        'steuersatz',
        'ust_id',
        'steuernummer',
        'bank_name',
        'iban',
        'bic',
        'notizen',
        'intern_ref',
        'pdf_path',
        'storno_von_id',
        'storno_pdf_path',
        'ist_storno',
        'ist_kleinunternehmer',
    ];

    protected $casts = [
        'date'              => 'date',
        'due_date'          => 'date',
        'service_date'      => 'date',
        'paid_at'           => 'date',
        'last_reminder_at'  => 'datetime',
        'net_amount'        => 'decimal:2',
        'tax_amount'        => 'decimal:2',
        'gross_amount'      => 'decimal:2',
        'tax_rate'          => 'decimal:2',
        'is_cancellation'   => 'boolean',
        'is_small_business' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if ($model->ist_storno && empty($model->rechnungsnummer)) {
                $model->assignRechnungsnummer();
            }
        });
    }

    public function assignRechnungsnummer(): void
    {
        if ($this->rechnungsnummer) {
            return;
        }

        $year = ($this->datum ?? now())->format('Y');
        $prefix = $this->ist_storno ? 'SRE' : 'RE';
        $maxNum = static::where('invoice_number', 'like', $prefix . '-' . $year . '-%')
            ->selectRaw("MAX(CAST(SUBSTRING(invoice_number, " . (strlen($prefix) + 7) . ") AS UNSIGNED)) as max_num")
            ->value('max_num') ?? 0;

        $this->rechnungsnummer = $prefix . '-' . $year . '-' . str_pad($maxNum + 1, 4, '0', STR_PAD_LEFT);
    }

    // ── Beziehungen ──────────────────────────────────────────

    public function auftrag(): BelongsTo
    {
        return $this->belongsTo(RechnungAuftrag::class, 'order_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(RechnungPosition::class, 'invoice_id')->orderBy('position');
    }

    public function stornoVon(): BelongsTo
    {
        return $this->belongsTo(Rechnung::class, 'cancellation_of_id');
    }

    public function stornoBeleg(): HasMany
    {
        return $this->hasMany(Rechnung::class, 'cancellation_of_id');
    }

    // ── Status-Helpers ───────────────────────────────────────

    public function isDraft(): bool        { return $this->status === self::STATUS_DRAFT; }
    public function isBestaetigt(): bool   { return $this->status === self::STATUS_BESTAETIGT; }
    public function isVersendet(): bool    { return $this->status === self::STATUS_VERSENDET; }
    public function isBezahlt(): bool      { return $this->status === self::STATUS_BEZAHLT; }
    public function isUeberfaellig(): bool { return $this->status === self::STATUS_UEBERFAELLIG; }
    public function isStorniert(): bool    { return $this->status === self::STATUS_STORNIERT; }

    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT]);
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_VERSENDET
            && $this->faelligkeitsdatum->isPast();
    }

    public function markAsBezahlt(?string $datum = null): void
    {
        $this->update([
            'status'      => self::STATUS_BEZAHLT,
            'bezahldatum' => $datum ?? now()->toDateString(),
        ]);
    }

    public function sendMahnung(?string $notizen = null): void
    {
        $this->update([
            'status'           => self::STATUS_UEBERFAELLIG,
            'mahnungen_count'  => $this->mahnungen_count + 1,
            'last_mahnung_at'  => now(),
            'mahnung_notizen'  => $notizen ?? $this->mahnung_notizen,
        ]);
    }

    public function createStornoBeleg(): self
    {
        $storno = new self();
        $storno->ist_storno = true;
        $storno->storno_von_id = $this->id;
        $storno->status = self::STATUS_STORNIERT;
        $storno->datum = now()->toDateString();
        $storno->faelligkeitsdatum = now()->toDateString();
        $storno->leistungsdatum = $this->leistungsdatum;

        // Kundendaten übernehmen
        $storno->kunde_name = $this->kunde_name;
        $storno->kunde_firma = $this->kunde_firma;
        $storno->kunde_email = $this->kunde_email;
        $storno->kunde_strasse = $this->kunde_strasse;
        $storno->kunde_plz = $this->kunde_plz;
        $storno->kunde_ort = $this->kunde_ort;
        $storno->kunde_land = $this->kunde_land;
        $storno->kunde_steuernummer = $this->kunde_steuernummer;

        // Beträge negieren
        $storno->nettobetrag = -$this->nettobetrag;
        $storno->steuerbetrag = -$this->steuerbetrag;
        $storno->bruttobetrag = -$this->bruttobetrag;
        $storno->steuersatz = $this->steuersatz;
        $storno->ist_kleinunternehmer = $this->ist_kleinunternehmer;
        $storno->waehrung = $this->waehrung;

        // Bankdaten übernehmen
        $storno->bank_name = $this->bank_name;
        $storno->iban = $this->iban;
        $storno->bic = $this->bic;
        $storno->ust_id = $this->ust_id;
        $storno->steuernummer = $this->steuernummer;

        $storno->notizen = __('billing.cancellation_for') . " {$this->rechnungsnummer}";
        $storno->intern_ref = $this->intern_ref;

        // Rechnungsnummer wird automatisch generiert (Booted)
        $storno->save();

        // Positionen kopieren (negiert)
        foreach ($this->positions as $pos) {
            $storno->positions()->create([
                'position'    => $pos->position,
                'beschreibung' => $pos->beschreibung,
                'menge'       => $pos->menge,
                'einheit'     => $pos->einheit,
                'einzelpreis' => $pos->einzelpreis,
                'nettobetrag' => -$pos->nettobetrag,
                'steuersatz'  => $pos->steuersatz,
                'rabatt'      => $pos->rabatt,
                'notizen'     => $pos->notizen,
            ]);
        }

        return $storno;
    }

    public function daysOverdue(): ?int
    {
        if (!$this->isOverdue() && !$this->isUeberfaellig()) {
            return null;
        }

        return (int) $this->faelligkeitsdatum->diffInDays(now());
    }

    public function statusLabel(): string
    {
        return match($this->status) {
            self::STATUS_DRAFT        => __('billing.draft'),
            self::STATUS_BESTAETIGT   => __('billing.confirmed'),
            self::STATUS_VERSENDET    => __('billing.sent'),
            self::STATUS_BEZAHLT      => __('billing.paid'),
            self::STATUS_UEBERFAELLIG => __('billing.overdue'),
            self::STATUS_STORNIERT    => __('billing.cancelled'),
            self::STATUS_DELIVERY_FAILED => 'Versand fehlgeschlagen',
            default => $this->status,
        };
    }

    public function statusBadgeClass(): string
    {
        return match($this->status) {
            self::STATUS_DRAFT        => 'status-pending',
            self::STATUS_BESTAETIGT   => 'status-warn',
            self::STATUS_VERSENDET    => 'status-ok',
            self::STATUS_BEZAHLT      => 'status-ok',
            self::STATUS_UEBERFAELLIG => 'status-error',
            self::STATUS_STORNIERT    => 'status-error',
            self::STATUS_DELIVERY_FAILED => 'status-error',
            default => 'status-pending',
        };
    }

    // ── Summen berechnen ─────────────────────────────────────

    public function recalculate(): void
    {
        $this->nettobetrag  = $this->positions->sum('nettobetrag');
        $this->steuerbetrag = $this->positions->sum(fn($p) => $p->nettobetrag * $p->steuersatz / 100);
        $this->bruttobetrag = $this->nettobetrag + $this->steuerbetrag;
        $this->save();
    }

    public function steuerAufschluesselung(): array
    {
        $gruppen = [];

        foreach ($this->positions as $pos) {
            $satz = (float) $pos->steuersatz;

            if (!isset($gruppen[$satz])) {
                $gruppen[$satz] = [
                    'satz'   => $satz,
                    'netto'  => 0.0,
                    'steuer' => 0.0,
                ];
            }

            $gruppen[$satz]['netto']  += (float) $pos->nettobetrag;
            $gruppen[$satz]['steuer'] += round((float) $pos->nettobetrag * $satz / 100, 2);
        }

        ksort($gruppen);

        return array_values($gruppen);
    }

    // ── Formatierung ─────────────────────────────────────────

    public function getBetragFormattedAttribute(): string
    {
        return number_format($this->bruttobetrag, 2, ',', '.') . ' €';
    }
}
