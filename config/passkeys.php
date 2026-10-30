<?php

declare(strict_types=1);

$relyingPartyId = env('PASSKEYS_RELYING_PARTY_ID')
    ?: env('TENANT_DOMAIN')
    ?: preg_replace('/^www\./', '', parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost');

return [
    'relying_party_id' => $relyingPartyId,
    'allowed_origins' => [],
    'user_handle_secret' => env('PASSKEYS_USER_HANDLE_SECRET', config('app.key')),
    'timeout' => 60000,
    'guard' => 'web',
    'middleware' => ['web'],
    'management_middleware' => [],
    'throttle' => 'throttle:6,1',
    'redirect' => '/dashboard',
];
