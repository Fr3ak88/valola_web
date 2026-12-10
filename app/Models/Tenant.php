<?php

namespace App\Models;

use App\Models\Crm\Customer;
use App\Models\Support\SupportTicket;
use App\Traits\AliasesLegacyBillingAttributes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    use AliasesLegacyBillingAttributes;

    protected function legacyBillingAttributeAliases(): array
    {
        return ['steuernummer' => 'tax_number', 'kleinunternehmer' => 'is_small_business', 'buchungskonten' => 'accounting_accounts'];
    }

    protected $fillable = [
        'name',
        'slug',
        'domain',
        'plan',
        'payment_status',
        'avv_accepted_at',
        'avv_version',
        'avv_accepted_ip',
        'mollie_payment_id',
        'billing_user_id',
        'company',
        'street',
        'zip',
        'city',
        'country',
        'phone',
        'modules',
        'ust_id',
        'steuernummer',
        'bank_name',
        'iban',
        'bic',
        'kleinunternehmer',
        'buchungskonten',
        'uses_custom_templates',
        'template_settings',
        'email',
        'imap_host',
        'imap_port',
        'imap_username',
        'imap_password',
        'imap_encryption',
        'imap_folder',
        'imap_active',
        'imap_last_check',
        'smtp_host',
        'smtp_port',
        'smtp_username',
        'smtp_password',
        'smtp_encryption',
        'smtp_from_address',
        'smtp_from_name',
        'support_smtp_host',
        'support_smtp_port',
        'support_smtp_username',
        'support_smtp_password',
        'support_smtp_encryption',
        'support_smtp_from_address',
        'support_smtp_from_name',
    ];

    protected $hidden = [
        'imap_password',
        'smtp_password',
        'support_smtp_password',
    ];

    protected function casts(): array
    {
        return [
            'modules' => 'array',
            'avv_accepted_at' => 'datetime',
            'imap_last_check' => 'datetime',
            'is_small_business' => 'boolean',
            'accounting_accounts' => 'array',
            'uses_custom_templates' => 'boolean',
            'template_settings' => 'array',
        ];
    }

    public function hasModule(string $key): bool
    {
        return in_array($key, $this->modules ?? []);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function billingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'billing_user_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

}
