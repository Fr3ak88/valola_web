<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$sessions = DB::table('sessions')->get();
echo count($sessions) . ' sessions found' . PHP_EOL;
foreach($sessions as $sess) {
    echo $sess->id . ' | ' . ($sess->user_id ?? 'null') . ' | ' . substr($sess->payload, 0, 100) . PHP_EOL;
}