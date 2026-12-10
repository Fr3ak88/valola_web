<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PlanSingleDatabaseImport extends Command
{
    protected $signature = 'single-db:import-plan {--tenant=* : Limit the report to legacy tenant IDs}';

    protected $description = 'Reports a repeatable, non-destructive plan for importing legacy tenant databases.';

    public function handle(): int
    {
        $tenantIds = $this->option('tenant');
        $tenants = Tenant::query()->when($tenantIds !== [], fn ($query) => $query->whereIn('id', $tenantIds))->get(['id', 'company']);

        $this->info('No data is read from or written to legacy tenant databases by this command.');
        $this->line('Target database: '.DB::getDatabaseName());

        foreach ($tenants as $tenant) {
            $this->line(sprintf('Installationseintrag %d (%s): tenant_id=%d bleibt fuer die Datenkompatibilitaet erhalten.', $tenant->id, $tenant->company, $tenant->id));
        }

        $this->newLine();
        $this->line('Required runbook: backup source and target; migrate a test copy; import parent tables then children in transactions; set tenant_id; verify counts and foreign keys; record completed tenant IDs; cut over only after validation.');

        return self::SUCCESS;
    }
}
