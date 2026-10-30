<?php

namespace App\Models\Email;

use Illuminate\Database\Eloquent\Model;

class EmailStorageAddOn extends Model
{
    protected $connection = 'central';

    protected $fillable = [
        'tenant_id', 'email_client_account_id', 'gigabytes', 'status', 'mollie_customer_id', 'mollie_payment_id',
        'mollie_subscription_id', 'activated_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return ['activated_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }
}
