<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable;

    // Authentication and tenant assignment must remain available before a
    // request switches the default connection to a tenant database.
    protected $connection = 'central';

    const ROLE_USER = 'user';

    const ROLE_FIRMENADMIN = 'firmenadmin';

    const ROLE_SUPERADMIN = 'superadmin';

    const ROLES = [
        self::ROLE_USER => 'Benutzer',
        self::ROLE_FIRMENADMIN => 'Firmen-Admin',
        self::ROLE_SUPERADMIN => 'Superadmin',
    ];

    const MODULES = [
        'customers' => 'Kunden',
        'products' => 'Produkte',
        'offers' => 'Angebote',
        'invoices' => 'Rechnungen und Aufträge',
        'support' => 'Support',
        'documents' => 'Dokumentenmanagement',
        'otl' => 'OneTimeLink',
        'email' => 'eMail Client',
        'import_export' => 'Import/Export',
        'projectplannung' => 'Projektplanung',
        'time_tracking' => 'Zeiterfassung',
        'maintenance' => 'Wartung',
        'field_service' => 'Außendienst',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'tenant_id',
        'role',
        'modules',
        'dashboard_widgets',
        'plan',
        'licensed_users',
        'payment_status',
        'mollie_payment_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'password' => 'hashed',
            'dashboard_widgets' => 'array',
            'modules' => 'array',
            'plan' => 'string',
            'licensed_users' => 'integer',
            'payment_status' => 'string',
            'mollie_payment_id' => 'string',
        ];
    }

    public function isSuperadmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function isFirmenadmin(): bool
    {
        return $this->role === self::ROLE_FIRMENADMIN;
    }

    public function canManageUsers(): bool
    {
        return in_array($this->role, [self::ROLE_FIRMENADMIN, self::ROLE_SUPERADMIN]);
    }

    public function enabledModules(): array
    {
        $tenantModules = $this->tenant?->modules ?? [];
        $modules = $this->modules === null
            ? $tenantModules
            : array_values(array_intersect($tenantModules, $this->modules));

        // Außendienst ist ein einzeln zuweisbarer Bereich des Wartungsmoduls.
        if (in_array('maintenance', $tenantModules, true)
            && ($this->modules === null || in_array('field_service', $this->modules, true))) {
            $modules[] = 'field_service';
        }

        return array_values(array_unique($modules));
    }

    public function hasModule(string $module): bool
    {
        return in_array($module, $this->enabledModules());
    }

    public function hasCompletedPayment(): bool
    {
        return $this->plan === 'free' || $this->payment_status === 'paid';
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }
}
