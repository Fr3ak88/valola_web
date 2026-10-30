<?php

declare(strict_types=1);

namespace App\Models;

use Laravel\Passkeys\Passkey as BasePasskey;

class Passkey extends BasePasskey
{
    protected $connection = 'central';
}
