<?php

use App\Models\CronJobSetting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Use persisted admin settings when available; definitions supply safe defaults before migration or during a database outage.
try {
    $cronJobSettings = Schema::connection('central')->hasTable('cron_job_settings')
        ? CronJobSetting::query()->get()->keyBy('job')
        : collect();
} catch (Throwable) {
    $cronJobSettings = collect();
}

foreach (CronJobSetting::definitions() as $job => $definition) {
    $setting = $cronJobSettings->get($job);

    if ($setting?->enabled ?? true) {
        Schedule::command($definition['command'])->{$setting?->frequency ?? $definition['frequency']}();
    }
}
