<?php

namespace App\Models\Email;

use Illuminate\Database\Eloquent\Model;

class EmailClientStorage extends Model
{
    protected $connection = 'tenant';

    protected $table = 'email_client_storage';

    protected $fillable = ['account_id', 'used_bytes', 'last_synced_at'];

    public function account()
    {
        return $this->belongsTo(EmailClientAccount::class, 'account_id');
    }

    protected function casts(): array
    {
        return ['last_synced_at' => 'datetime'];
    }
}
