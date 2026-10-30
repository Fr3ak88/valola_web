<?php

namespace App\Models\Email;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class EmailClientAccount extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'account_name', 'type', 'imap_host', 'imap_port', 'imap_username', 'imap_password', 'imap_encryption', 'imap_folder',
        'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 'smtp_encryption', 'smtp_from_address', 'smtp_from_name',
        'oauth_provider', 'oauth_refresh_token', 'oauth_email',
    ];

    protected $hidden = [
        'imap_password',
        'smtp_password',
        'oauth_refresh_token',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(EmailClientMessage::class, 'account_id');
    }

    protected static function booted(): void
    {
        static::deleting(function (self $account): void {
            EmailClientMessage::on('tenant')->where('account_id', $account->id)
                ->pluck('mime_path')
                ->each(fn (string $path) => Storage::disk('local')->delete($path));
        });
    }
}
