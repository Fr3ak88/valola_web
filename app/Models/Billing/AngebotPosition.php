<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\AliasesLegacyBillingAttributes;

class AngebotPosition extends Model
{
    use AliasesLegacyBillingAttributes;

    protected $table = 'offer_positions';

    protected function legacyBillingAttributeAliases(): array
    {
        return ['angebot_id' => 'offer_id', 'beschreibung' => 'description', 'menge' => 'quantity', 'einheit' => 'unit', 'einzelpreis' => 'unit_price', 'steuersatz' => 'tax_rate', 'rabatt' => 'discount', 'notizen' => 'notes'];
    }

    protected $fillable = ['position', 'beschreibung', 'menge', 'einheit', 'einzelpreis', 'steuersatz', 'rabatt', 'notizen'];
    protected $casts = ['quantity' => 'decimal:2', 'unit_price' => 'decimal:2', 'tax_rate' => 'decimal:2', 'discount' => 'decimal:2'];
    public function angebot(): BelongsTo { return $this->belongsTo(Angebot::class, 'offer_id'); }
    public function getNettobetragAttribute(): float { return round($this->menge * $this->einzelpreis * (1 - $this->rabatt / 100), 2); }
}
