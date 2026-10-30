<?php

namespace App\Models\Crm;

use App\Models\Billing\Rechnung;
use App\Http\Controllers\Email\EmailSettingsController;
use App\Models\Tenant;
use App\Models\Support\SupportTicket;

use App\Traits\HasTenant;
use App\Traits\InteractsWithDocuments;
use App\Traits\AliasesLegacyBillingAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use App\Mail\CustomerInvitationMail;
use Illuminate\Support\Facades\Mail;

class Customer extends Authenticatable
{
    use HasTenant, AliasesLegacyBillingAttributes, InteractsWithDocuments;

    protected function legacyBillingAttributeAliases(): array
    {
        return ['kundennummer' => 'customer_number'];
    }

    protected static function bootHasTenant(): void
    {
        static::creating(function (self $customer) {
            if (empty($customer->tenant_id) && tenancy()->initialized) {
                $customer->tenant_id = tenancy()->tenant->id;
            }
        });
    }

    protected $fillable = [
        'tenant_id',
        'external_id',
        'kundennummer',
        'name',
        'email',
        'password',
        'phone',
        'company',
        'street',
        'zip',
        'city',
        'country',
        'invite_token',
        'invite_expires_at',
        'invite_accepted',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'invite_expires_at' => 'datetime',
            'invite_accepted' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Rechnung::class, 'customer_id');
    }

    public function resolveRouteBinding($value, $field = null)
    {
        // Customers reside in the active tenant database already. Do not hide
        // legacy records whose tenant_id was not persisted correctly.
        return $this->withoutGlobalScope('tenant')
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->first();
    }

    public static function generateNextKundennummer(?int $tenantId = null): string
    {
        $query = static::query();
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        $last = $query->where('customer_number', 'LIKE', 'KD%')
            ->orderByRaw("CAST(SUBSTRING(customer_number, 3) AS UNSIGNED) DESC")
            ->value('customer_number');

        if ($last && preg_match('/^KD(\d+)$/', $last, $m)) {
            $next = (int) $m[1] + 1;
        } else {
            $next = 1;
        }

        return 'KD' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    public static function generateInviteToken(): string
    {
        return Str::random(40);
    }

    public function sendInvitation(): void
    {
        $this->invite_token = self::generateInviteToken();
        $this->invite_expires_at = now()->addDays(7);
        $this->invite_accepted = false;
        $this->save();

        $mail = new CustomerInvitationMail($this, $this->tenant);

        if (! EmailSettingsController::sendFromTenant(
            $this->tenant,
            fn ($mailer) => $mailer->to($this->email)->send($mail)
        )) {
            Mail::to($this->email)->send($mail);
        }
    }

    public function acceptInvitation(string $password): void
    {
        $this->password = $password;
        $this->invite_token = null;
        $this->invite_expires_at = null;
        $this->invite_accepted = true;
        $this->save();
    }

    public function hasValidInvitation(): bool
    {
        return $this->invite_token
            && ! $this->invite_accepted
            && $this->invite_expires_at
            && $this->invite_expires_at->isFuture();
    }
}
