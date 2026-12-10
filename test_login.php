<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Test login
$customer = App\Models\Crm\Customer::where('email', 'eugen@fritzler.fr')->first();
echo "Customer: {$customer->name} | ID: {$customer->id} | tenant_id: {$customer->tenant_id}" . PHP_EOL;

// Test guard
$guard = app('auth')->guard('customer');
echo "Guard class: " . get_class($guard) . PHP_EOL;
echo "Guard provider: " . get_class($guard->getProvider()) . PHP_EOL;

// Try login
$loggedIn = $guard->loginUsingId($customer->id);
echo "Login using ID: " . ($loggedIn ? 'success' : 'failed') . PHP_EOL;

$user = $guard->user();
echo "Logged in user: " . ($user ? $user->name : 'null') . PHP_EOL;

// Check session
session_start();
echo "Session ID: " . session_id() . PHP_EOL;
