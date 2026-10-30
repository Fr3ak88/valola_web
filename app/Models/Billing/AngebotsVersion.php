<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\AliasesLegacyBillingAttributes;

class AngebotsVersion extends Model
{
    use AliasesLegacyBillingAttributes;

    protected $table = 'offer_versions';
    protected function legacyBillingAttributeAliases(): array { return ['angebot_id' => 'offer_id', 'archiviert_am' => 'archived_at']; }
    protected $fillable = ['version', 'snapshot', 'pdf_path', 'content_hash', 'archiviert_am'];
    protected $casts = ['snapshot' => 'array', 'archived_at' => 'datetime'];
    public function angebot(): BelongsTo { return $this->belongsTo(Angebot::class, 'offer_id'); }
}
