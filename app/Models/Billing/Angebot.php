<?php

namespace App\Models\Billing;

use App\Models\Crm\Customer;
use App\Traits\BelongsToTenant;
use App\Traits\AliasesLegacyBillingAttributes;
use App\Traits\InteractsWithDocuments;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Angebot extends Model
{
    use BelongsToTenant, AliasesLegacyBillingAttributes, InteractsWithDocuments;

    protected $table = 'offers';

    protected function legacyBillingAttributeAliases(): array
    {
        return ['angebotsnummer' => 'offer_number', 'kunde_name' => 'customer_name', 'kunde_firma' => 'customer_company', 'kunde_email' => 'customer_email', 'kunde_strasse' => 'customer_street', 'kunde_plz' => 'customer_zip', 'kunde_ort' => 'customer_city', 'kunde_land' => 'customer_country', 'notizen' => 'notes', 'gueltig_bis' => 'valid_until', 'ist_kleinunternehmer' => 'is_small_business', 'rechnung_auftrag_id' => 'order_id'];
    }

    public const STATUS_ENTWURF = 'entwurf';

    public const STATUS_VERSENDET = 'versendet';

    public const STATUS_ANNAHME_AUSSTEHEND = 'annahme_ausstehend';

    public const STATUS_ANGENOMMEN = 'angenommen';

    public const STATUS_ABGELEHNT = 'abgelehnt';

    public const STATUS_ABGELAUFEN = 'abgelaufen';

    public const STATUS_WIDERRUFEN = 'widerrufen';

    protected $fillable = [
        'tenant_id', 'angebotsnummer', 'customer_id', 'kunde_name', 'kunde_firma', 'kunde_email',
        'kunde_strasse', 'kunde_plz', 'kunde_ort', 'kunde_land', 'notizen', 'gueltig_bis', 'status',
        'ist_kleinunternehmer', 'public_token_hash', 'public_token_expires_at', 'sent_at', 'accepted_at',
        'rechnung_auftrag_id',
    ];

    protected $casts = [
        'valid_until' => 'date', 'is_small_business' => 'boolean', 'public_token_expires_at' => 'datetime',
        'sent_at' => 'datetime', 'accepted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $angebot) {
            $angebot->angebotsnummer ??= self::naechsteAngebotsnummer();
        });
    }

    public static function naechsteAngebotsnummer(): string
    {
        $prefix = 'AG-'.now()->format('Y').'-';
        $last = self::where('offer_number', 'like', $prefix.'%')->orderByDesc('offer_number')->value('offer_number');

        return $prefix.str_pad($last ? (int) substr($last, -4) + 1 : 1, 4, '0', STR_PAD_LEFT);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(AngebotPosition::class, 'offer_id')->orderBy('position');
    }

    public function versionen(): HasMany
    {
        return $this->hasMany(AngebotsVersion::class, 'offer_id')->orderByDesc('version');
    }

    public function ereignisse(): HasMany
    {
        return $this->hasMany(AngebotsEreignis::class, 'offer_id')->orderBy('id');
    }

    public function auftrag(): BelongsTo
    {
        return $this->belongsTo(RechnungAuftrag::class, 'order_id');
    }

    public function nettobetrag(): float
    {
        return round($this->positions->sum(fn ($p) => $p->nettobetrag), 2);
    }

    public function steuerbetrag(): float
    {
        return round($this->positions->sum(fn ($p) => $p->nettobetrag * $p->steuersatz / 100), 2);
    }

    public function bruttobetrag(): float
    {
        return $this->nettobetrag() + $this->steuerbetrag();
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [self::STATUS_ANGENOMMEN, self::STATUS_ABGELEHNT, self::STATUS_WIDERRUFEN], true);
    }

    public function canBeSent(): bool
    {
        return in_array($this->status, [self::STATUS_ENTWURF, self::STATUS_WIDERRUFEN], true);
    }

    public function isExpired(): bool
    {
        return $this->gueltig_bis->copy()->endOfDay()->isPast() && ! $this->isFinal();
    }
}
