<?php

declare(strict_types=1);

return [
    // Mollie is deliberately opt-in. All three values are required for invoice payments.
    'enabled' => env('MOLLIE_ENABLED', false),
    'key' => env('MOLLIE_KEY'),
    'webhook_token' => env('MOLLIE_WEBHOOK_TOKEN'),
];
