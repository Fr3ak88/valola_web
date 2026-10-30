<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\TenantScoped;
use App\Traits\AliasesLegacyBillingAttributes;

class RechnungPosition extends Model
{
    use TenantScoped, AliasesLegacyBillingAttributes;
    protected $table = 'invoice_positions';

    protected function legacyBillingAttributeAliases(): array
    {
        return ['rechnung_id' => 'invoice_id', 'produkt_id' => 'product_id', 'beschreibung' => 'description', 'menge' => 'quantity', 'einheit' => 'unit', 'einzelpreis' => 'unit_price', 'nettobetrag' => 'net_amount', 'steuersatz' => 'tax_rate', 'rabatt' => 'discount', 'notizen' => 'notes'];
    }
    protected $fillable = [
        'rechnung_id',
        'position',
        'beschreibung',
        'menge',
        'einheit',
        'einzelpreis',
        'nettobetrag',
        'steuersatz',
        'rabatt',
        'notizen',
        'produkt_id',
    ];

    protected $casts = [
        'quantity'    => 'decimal:2',
        'unit_price'  => 'decimal:2',
        'net_amount'  => 'decimal:2',
        'tax_rate'    => 'decimal:2',
        'discount'    => 'decimal:2',
    ];

    public function rechnung(): BelongsTo
    {
        return $this->belongsTo(Rechnung::class, 'invoice_id');
    }

    public function getZeilenbetragAttribute(): float
    {
        return $this->menge * $this->einzelpreis;
    }
}
