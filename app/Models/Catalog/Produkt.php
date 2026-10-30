<?php

namespace App\Models\Catalog;

use App\Traits\BelongsToTenant;
use App\Traits\AliasesLegacyBillingAttributes;
use Illuminate\Database\Eloquent\Model;

class Produkt extends Model
{
    use BelongsToTenant, AliasesLegacyBillingAttributes;

    protected $table = 'products';

    protected function legacyBillingAttributeAliases(): array
    {
        return ['artikelnummer' => 'article_number', 'beschreibung' => 'description', 'kurzbeschreibung' => 'short_description', 'einzelpreis' => 'unit_price', 'steuersatz' => 'tax_rate', 'einheit' => 'unit', 'gewicht' => 'weight', 'laenge' => 'length', 'breite' => 'width', 'hoehe' => 'height', 'produktart' => 'product_type', 'ertragskonto' => 'revenue_account'];
    }

    protected $fillable = [
        'tenant_id',
        'external_id',
        'artikelnummer',
        'name',
        'beschreibung',
        'kurzbeschreibung',
        'images',
        'files',
        'ean',
        'einzelpreis',
        'steuersatz',
        'einheit',
        'gewicht',
        'laenge',
        'breite',
        'hoehe',
        'status',
        'produktart',
        'ertragskonto',
        'service_action',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'weight' => 'decimal:2',
        'length' => 'decimal:2',
        'width' => 'decimal:2',
        'height' => 'decimal:2',
        'images' => 'array',
        'files' => 'array',
    ];

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function scopeSearch($query, ?string $search)
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('article_number', 'LIKE', "%{$search}%")
                ->orWhere('name', 'LIKE', "%{$search}%")
                ->orWhere('ean', 'LIKE', "%{$search}%");
        });
    }
}
