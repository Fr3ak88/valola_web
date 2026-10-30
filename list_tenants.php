<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$tenants = \App\Models\Tenant::all();
foreach ($tenants as $t) {
    echo "Name: {$t->name} | Slug: {$t->slug} | Company: {$t->company} | Domain: " . ($t->domain ?? 'none') . PHP_EOL;
}