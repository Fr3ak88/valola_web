<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\AliasesLegacyBillingAttributes;

class AngebotsEreignis extends Model
{
    use AliasesLegacyBillingAttributes;

    protected $table = 'offer_events';
    protected function legacyBillingAttributeAliases(): array { return ['angebot_id' => 'offer_id', 'angebots_version_id' => 'offer_version_id', 'typ' => 'type', 'bestaetigt_am' => 'confirmed_at', 'daten' => 'data', 'ereignet_am' => 'occurred_at']; }
    protected $fillable = ['angebots_version_id', 'typ', 'actor_email', 'ip_address', 'user_agent', 'token_hash', 'token_expires_at', 'bestaetigt_am', 'daten', 'previous_hash', 'event_hash', 'ereignet_am'];
    protected $casts = ['data' => 'array', 'token_expires_at' => 'datetime', 'confirmed_at' => 'datetime', 'occurred_at' => 'datetime'];
    public function angebot(): BelongsTo { return $this->belongsTo(Angebot::class, 'offer_id'); }
    public function version(): BelongsTo { return $this->belongsTo(AngebotsVersion::class, 'offer_version_id'); }
}
