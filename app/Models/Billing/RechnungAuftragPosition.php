<?php

namespace App\Models\Billing;

use App\Models\Catalog\Produkt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\TenantScoped;
use App\Traits\AliasesLegacyBillingAttributes;

class RechnungAuftragPosition extends Model
{
    use TenantScoped, AliasesLegacyBillingAttributes;
    protected $table = 'order_positions';

    protected function legacyBillingAttributeAliases(): array
    {
        return ['rechnung_auftrag_id' => 'order_id', 'produkt_id' => 'product_id', 'beschreibung' => 'description', 'menge' => 'quantity', 'einheit' => 'unit', 'einzelpreis' => 'unit_price', 'steuersatz' => 'tax_rate', 'rabatt' => 'discount', 'notizen' => 'notes'];
    }

    protected $fillable = [
        'rechnung_auftrag_id',
        'position',
        'beschreibung',
        'menge',
        'einheit',
        'einzelpreis',
        'steuersatz',
        'rabatt',
        'notizen',
        'produkt_id',
    ];

    protected $casts = [
        'quantity'    => 'decimal:2',
        'unit_price'  => 'decimal:2',
        'tax_rate'    => 'decimal:2',
        'discount'    => 'decimal:2',
    ];

    public function auftrag(): BelongsTo
    {
        return $this->belongsTo(RechnungAuftrag::class, 'order_id');
    }

    public function produkt(): BelongsTo
    {
        return $this->belongsTo(Produkt::class, 'product_id');
    }

    public function getNettobetragAttribute(): float
    {
        $basis = $this->menge * $this->einzelpreis;
        return round($basis * (1 - $this->rabatt / 100), 2);
    }
}
