<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserPaymentDecisionTest extends TestCase
{
    public function test_free_plan_does_not_require_a_completed_payment(): void
    {
        $user = new User(['plan' => 'free', 'payment_status' => 'pending']);

        $this->assertTrue($user->hasCompletedPayment());
    }

    public function test_standard_plan_requires_a_paid_status(): void
    {
        $pendingUser = new User(['plan' => 'standard', 'payment_status' => 'pending']);
        $paidUser = new User(['plan' => 'standard', 'payment_status' => 'paid']);

        $this->assertFalse($pendingUser->hasCompletedPayment());
        $this->assertTrue($paidUser->hasCompletedPayment());
    }
}
