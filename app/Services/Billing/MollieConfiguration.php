<?php

declare(strict_types=1);

namespace App\Services\Billing;

use Illuminate\Http\Request;

class MollieConfiguration
{
    public function isEnabled(): bool
    {
        return config('mollie.enabled') === true
            && is_string(config('mollie.key'))
            && config('mollie.key') !== ''
            && is_string(config('mollie.webhook_token'))
            && config('mollie.webhook_token') !== '';
    }

    public function hasValidWebhookToken(Request $request): bool
    {
        $token = $request->query('token');
        $configuredToken = config('mollie.webhook_token');

        return $this->isEnabled()
            && is_string($token)
            && is_string($configuredToken)
            && hash_equals($configuredToken, $token);
    }
}
