<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Stancl\JobPipeline\JobPipeline;
use Stancl\Tenancy\DatabaseConfig;
use Stancl\Tenancy\Events\DatabaseMigrated;
use Stancl\Tenancy\Events\TenancyEnded;
use Stancl\Tenancy\Events\TenancyInitialized;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Stancl\Tenancy\Jobs\CreateDatabase;
use Stancl\Tenancy\Jobs\DeleteDatabase;
use Stancl\Tenancy\Jobs\MigrateDatabase;
use Stancl\Tenancy\Listeners\BootstrapTenancy;
use Stancl\Tenancy\Listeners\RevertToCentralContext;

class TenancyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        DatabaseConfig::generateDatabaseNamesUsing(
            fn ($tenant) => Str::slug($tenant->company),
        );

        Event::listen(TenancyInitialized::class, BootstrapTenancy::class);
        Event::listen(TenancyEnded::class, RevertToCentralContext::class);

        Event::listen(TenantCreated::class, JobPipeline::make([
            CreateDatabase::class,
            MigrateDatabase::class,
        ])->send(fn (TenantCreated $event) => $event->tenant)->shouldBeQueued(false)->toListener());

        Event::listen(TenantDeleted::class, JobPipeline::make([
            DeleteDatabase::class,
        ])->send(fn (TenantDeleted $event) => $event->tenant)->shouldBeQueued(false)->toListener());

        Event::listen(DatabaseMigrated::class, function (DatabaseMigrated $event): void {
            // Tenant-owned tables keep local foreign keys to this minimal row.
            \Illuminate\Support\Facades\DB::connection('tenant')->table('tenants')->updateOrInsert([
                'id' => $event->tenant->id,
            ]);
        });
    }
}
