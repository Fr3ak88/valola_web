<?php

namespace App\Models\Email;

use Illuminate\Database\Eloquent\Model;

class EmailOAuthProvider extends Model
{
    protected $connection = 'central';

    protected $table = 'email_oauth_providers';

    protected $fillable = [
        'provider',
        'client_id',
        'client_secret',
        'client_secret_expires_at',
        'expiry_reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'client_secret_expires_at' => 'date',
            'expiry_reminder_sent_at' => 'datetime',
        ];
    }
}
