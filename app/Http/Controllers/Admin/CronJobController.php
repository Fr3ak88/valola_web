<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CronJobSetting;
use Illuminate\Http\Request;

class CronJobController extends Controller
{
    public function index()
    {
        $settings = CronJobSetting::query()->get()->keyBy('job');

        return view('admin.cron-jobs.index', [
            'definitions' => CronJobSetting::definitions(),
            'frequencies' => CronJobSetting::frequencies(),
            'settings' => $settings,
        ]);
    }

    public function update(Request $request)
    {
        $frequencies = array_keys(CronJobSetting::frequencies());
        $definitions = CronJobSetting::definitions();

        $request->validate([
            'jobs' => ['required', 'array'],
            'jobs.*.frequency' => ['required', 'in:'.implode(',', $frequencies)],
        ]);

        foreach ($definitions as $job => $definition) {
            $frequency = $request->input("jobs.$job.frequency", $definition['frequency']);

            CronJobSetting::query()->updateOrCreate(
                ['job' => $job],
                [
                    'enabled' => $request->boolean("jobs.$job.enabled"),
                    'frequency' => $frequency,
                ],
            );
        }

        return back()->with('success', 'Cronjob-Einstellungen wurden gespeichert.');
    }
}
