<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PasskeyRoutesTest extends TestCase
{
    public function test_passwordless_package_routes_are_disabled(): void
    {
        self::assertFalse(Route::has('passkey.login'));
        self::assertFalse(Route::has('passkey.login-options'));
    }

    public function test_passkey_two_factor_endpoints_require_authentication(): void
    {
        $route = Route::getRoutes()->getByName('two-factor.passkey.options');

        self::assertNotNull($route);
        self::assertContains('auth', $route->middleware());
        self::assertNotContains('tenant', $route->middleware());
    }

    public function test_passkey_registration_requires_authentication(): void
    {
        $route = Route::getRoutes()->getByName('two-factor.passkey.register.options');

        self::assertNotNull($route);
        self::assertContains('auth', $route->middleware());
        self::assertNotContains('tenant', $route->middleware());
    }
}
