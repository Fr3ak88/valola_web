<?php

namespace App\Models;

use App\Models\Crm\Customer;
use App\Models\Support\SupportTicket;
use App\Traits\AliasesLegacyBillingAttributes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, AliasesLegacyBillingAttributes;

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

    /**
     * Keep the existing tenant metadata in dedicated central columns. Internal
     * tenancy data, such as the generated database name, remains in `data`.
     */
    public static function getCustomColumns(): array
    {
        return [
            'id', 'name', 'slug', 'domain', 'plan', 'payment_status', 'avv_accepted_at',
            'avv_version', 'avv_accepted_ip', 'mollie_payment_id', 'billing_user_id',
            'company', 'street', 'zip', 'city', 'country', 'phone', 'modules',
             'ust_id',
             'tax_number', 'bank_name', 'iban', 'bic', 'is_small_business', 'accounting_accounts', 'uses_custom_templates', 'template_settings', 'email', 'imap_host', 'imap_port',
            'imap_username', 'imap_password', 'imap_encryption', 'imap_folder', 'imap_active',
            'imap_last_check', 'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password',
            'smtp_encryption', 'smtp_from_address', 'smtp_from_name', 'support_smtp_host',
            'support_smtp_port', 'support_smtp_username', 'support_smtp_password',
            'support_smtp_encryption', 'support_smtp_from_address', 'support_smtp_from_name',
             'database_name',
            'data', 'created_at', 'updated_at',
        ];
    }

    public function getInternal(string $key)
    {
        if ($key === 'db_name') {
            return $this->database_name ?: Str::slug($this->company);
        }

        $value = parent::getInternal($key);

        // A previous failed provisioning attempt may have persisted an empty
        // db_name. Treat it as unset so the company-name generator is used.
        if ($key === 'db_name' && blank($value)) {
            return Str::slug($this->company);
        }

        return $value;
    }

    public function setInternal(string $key, $value)
    {
        if ($key === 'db_name') {
            $this->database_name = $value;
            unset($this->attributes['tenancy_db_name']);

            return $this;
        }

        return parent::setInternal($key, $value);
    }

    protected function getDirtyForUpdate(): array
    {
        $dirty = parent::getDirtyForUpdate();
        unset($dirty['tenancy_db_name']);

        return $dirty;
    }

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
