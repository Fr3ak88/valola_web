<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProvisionExistingTenantDatabases extends Command
{
    protected $signature = 'tenants:provision-existing
                            {--tenant=* : Tenant-ID(s), die provisioniert werden sollen}
                            {--use-company-database-name : Neue Datenbank mit dem Firmennamen statt eines bestehenden Legacy-Namens verwenden}
                            {--fresh : Tabellen der Ziel-Datenbank neu erstellen; nur für eine leere Tenant-Datenbank verwenden}';

    protected $description = 'Erstellt Tenant-Datenbanken für Bestands-Tenants und überträgt deren Daten aus der zentralen Datenbank';

    public function handle(): int
    {
        $tenantIds = $this->option('tenant');
        $tenants = Tenant::when($tenantIds, fn ($query) => $query->whereIn('id', $tenantIds))->get();

        if ($tenants->isEmpty()) {
            $this->warn('Keine passenden Tenants gefunden.');

            return self::SUCCESS;
        }

        foreach ($tenants as $tenant) {
            $this->info("Provisioniere {$tenant->company} (Tenant {$tenant->id})...");

            try {
                $this->useCompanyDatabaseName($tenant);
                $this->provision($tenant);
                $transfer = $this->copyData($tenant);
                $this->line(sprintf(
                    'Quelle: %s | Quelldatensätze: %d | Kopierte Datensätze: %d',
                    DB::connection('central')->getDatabaseName(),
                    array_sum($transfer['source']),
                    array_sum($transfer['copied']),
                ));

                foreach ($transfer['source'] as $table => $sourceCount) {
                    if ($sourceCount > 0) {
                        $this->line("  {$table}: {$sourceCount} Quelle, " . ($transfer['copied'][$table] ?? 0) . ' kopiert');
                    }
                }
            } catch (\Throwable $exception) {
                $this->error("Tenant {$tenant->id}: {$exception->getMessage()}");

                return self::FAILURE;
            }
        }

        $this->info('Bestands-Tenants wurden erfolgreich provisioniert und migriert.');

        return self::SUCCESS;
    }

    private function provision(Tenant $tenant): void
    {
        if (! $tenant->database()->manager()->databaseExists($tenant->database()->getName())) {
            $tenant->database()->manager()->createDatabase($tenant);
        }

        if ($this->option('fresh')) {
            $this->freshMigrate($tenant);

            return;
        }

        foreach ([database_path('migrations/tenant')] as $path) {
            $exitCode = Artisan::call('tenants:migrate', [
                '--tenants' => [$tenant->getTenantKey()],
                '--force' => true,
                '--path' => $path,
                '--realpath' => true,
            ]);

            if ($exitCode !== self::SUCCESS) {
                throw new \RuntimeException(Artisan::output());
            }
        }
    }

    private function freshMigrate(Tenant $tenant): void
    {
        tenancy()->initialize($tenant);
        $connection = config('database.connections.central');
        $connection['url'] = null;
        $connection['database'] = \Illuminate\Support\Str::slug($tenant->company);
        config(['database.connections.tenant' => $connection]);
        DB::purge('tenant');

        try {
            $exitCode = Artisan::call('migrate:fresh', [
                '--database' => 'tenant',
                '--path' => database_path('migrations/tenant'),
                '--realpath' => true,
                '--force' => true,
            ]);

            if ($exitCode !== self::SUCCESS) {
                throw new \RuntimeException(Artisan::output());
            }

            DB::connection('tenant')->table('tenants')->updateOrInsert(
                ['id' => $tenant->id],
            );
        } finally {
            tenancy()->end();
        }
    }

    private function useCompanyDatabaseName(Tenant $tenant): void
    {
        if (! $this->option('use-company-database-name')) {
            return;
        }

        $databaseName = \Illuminate\Support\Str::slug($tenant->company);
        if ($tenant->database()->getName() === $databaseName) {
            return;
        }

        if ($tenant->database()->manager()->databaseExists($databaseName)) {
            throw new \RuntimeException("Die Datenbank {$databaseName} existiert bereits.");
        }

        // Keep the old database untouched. The following provisioning run
        // creates and fills the company-named database from the central data.
        DB::connection('central')->table('tenants')->where('id', $tenant->id)->update([
            'database_name' => $databaseName,
        ]);
        $tenant->refresh();
    }

    private function copyData(Tenant $tenant): array
    {
        $central = DB::connection('central');
        $schema = $central->getDatabaseName();
        $tables = $this->tenantTables($schema);
        $foreignKeys = $this->foreignKeys($schema);
        $sourceCounts = [];

        foreach ($tables as $table) {
            $sourceCounts[$table] = $central->table($table)
                ->where('tenant_id', $tenant->id)
                ->count();
        }

        tenancy()->initialize($tenant);
        $connection = config('database.connections.central');
        $connection['url'] = null;
        $connection['database'] = $tenant->database_name ?: \Illuminate\Support\Str::slug($tenant->company);
        config(['database.connections.tenant' => $connection]);
        DB::purge('tenant');
        DB::setDefaultConnection('tenant');

        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');

            $copiedIds = [];
            foreach ($tables as $table) {
                $copiedIds[$table] = $this->copyRows(
                    $table,
                    $central->table($table)->where('tenant_id', $tenant->id),
                );
            }

            // Child tables do not always have tenant_id. Follow their foreign
            // keys from tenant-owned parent records until no new records remain.
            do {
                $copiedInPass = false;

                foreach ($foreignKeys as $foreignKey) {
                    $parentIds = $copiedIds[$foreignKey->REFERENCED_TABLE_NAME] ?? [];
                    if ($parentIds === []) {
                        continue;
                    }

                    $childIds = $this->copyRowsForParent(
                        $foreignKey->TABLE_NAME,
                        $foreignKey->COLUMN_NAME,
                        $parentIds,
                        $central,
                    );
                    $newIds = array_values(array_diff($childIds, $copiedIds[$foreignKey->TABLE_NAME] ?? []));

                    if ($newIds !== []) {
                        $copiedIds[$foreignKey->TABLE_NAME] = array_values(array_unique([
                            ...($copiedIds[$foreignKey->TABLE_NAME] ?? []),
                            ...$newIds,
                        ]));
                        $copiedInPass = true;
                    }
                }
            } while ($copiedInPass);

            return [
                'source' => $sourceCounts,
                'copied' => collect($copiedIds)
                    ->map(fn (array $ids) => count($ids))
                    ->all(),
            ];
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            tenancy()->end();
        }
    }

    private function tenantTables(string $schema): array
    {
        return collect(DB::connection('central')->select(
            'SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND COLUMN_NAME = ? ORDER BY TABLE_NAME',
            [$schema, 'tenant_id'],
        ))->pluck('TABLE_NAME')
            ->reject(fn (string $table) => $table === 'tenants' || ! Schema::connection('central')->hasTable($table))
            ->values()
            ->all();
    }

    private function foreignKeys(string $schema): array
    {
        return collect(DB::connection('central')->select(
            'SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$schema],
        ))->filter(fn (object $key) => $key->TABLE_NAME !== 'tenants')
            ->values()
            ->all();
    }

    private function copyRowsForParent(string $table, string $column, array $parentIds, $central): array
    {
        $ids = [];

        foreach (array_chunk($parentIds, 500) as $parentIdChunk) {
            $ids = [...$ids, ...$this->copyRows(
                $table,
                $central->table($table)->whereIn($column, $parentIdChunk),
            )];
        }

        return array_values(array_unique($ids));
    }

    private function copyRows(string $table, $query): array
    {
        if (! Schema::connection('tenant')->hasTable($table)) {
            if (! $query->exists()) {
                return [];
            }

            $database = DB::connection('tenant')->getDatabaseName();
            throw new \RuntimeException("Die Tenant-Datenbank {$database} enthält die Tabelle {$table} nicht. Die Tenant-Migrationen wurden nicht vollständig ausgeführt.");
        }

        $ids = [];
        $query->orderBy('id')->chunkById(500, function ($rows) use ($table, &$ids): void {
            $records = $rows->map(fn (object $row) => (array) $row)->all();
            DB::table($table)->upsert($records, ['id']);
            $ids = [...$ids, ...array_column($records, 'id')];
        });

        return array_values(array_unique($ids));
    }
}
