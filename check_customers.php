<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$customers = App\Models\Crm\Customer::all();
foreach ($customers as $c) {
    echo "Customer: {$c->name} | email: {$c->email} | tenant_id: {$c->tenant_id} | hasTenant: " . ($c->tenant ? 'yes' : 'no') . PHP_EOL;
}
