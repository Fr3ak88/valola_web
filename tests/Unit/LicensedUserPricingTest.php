<?php

namespace Tests\Unit;

use App\Http\Controllers\Billing\PaymentController;
use PHPUnit\Framework\TestCase;

class LicensedUserPricingTest extends TestCase
{
    public function test_each_licensed_user_costs_25_eur_per_month(): void
    {
        $this->assertSame('25.00', PaymentController::USER_PRICE);
        $this->assertSame('75.00', number_format(3 * (float) PaymentController::USER_PRICE, 2, '.', ''));
    }
}
