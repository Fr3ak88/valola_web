<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$config = config('session');
echo 'Driver: ' . $config['driver'] . PHP_EOL;
echo 'Lifetime: ' . $config['lifetime'] . PHP_EOL;
echo 'Domain: ' . ($config['domain'] ?? 'none') . PHP_EOL;
echo 'Secure: ' . ($config['secure'] ?? 'false') . PHP_EOL;
echo 'SameSite: ' . ($config['same_site'] ?? 'lax') . PHP_EOL;