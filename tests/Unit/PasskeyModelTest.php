<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Passkey;
use App\Models\User;
use Laravel\Passkeys\Contracts\PasskeyUser;
use PHPUnit\Framework\TestCase;

class PasskeyModelTest extends TestCase
{
    public function test_credentials_use_the_default_connection(): void
    {
        self::assertNull((new Passkey)->getConnectionName());
    }

    public function test_user_supports_passkeys(): void
    {
        self::assertInstanceOf(PasskeyUser::class, new User);
    }
}
