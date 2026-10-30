<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Auth\GenerateBiometricPasskeyRegistrationOptions;
use App\Models\Billing\RechnungAuftrag;
use App\Models\Passkey;
use App\Models\Support\SupportTicket;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Passkeys::ignoreRoutes();
        Passkeys::usePasskeyModel(Passkey::class);
        $this->app->bind(GenerateRegistrationOptions::class, GenerateBiometricPasskeyRegistrationOptions::class);
    }

    public function boot(): void
    {
        // Keep already-cached production routes working while deployments clear
        // the old module controller namespaces.
        foreach ([
            'App\\Administration\\Http\\Controllers\\FirmenadminController' => 'App\\Http\\Controllers\\Administration\\FirmenadminController',
            'App\\Billing\\Http\\Controllers\\BuchhaltungSettingsController' => 'App\\Http\\Controllers\\Billing\\BuchhaltungSettingsController',
            'App\\Billing\\Http\\Controllers\\PaymentController' => 'App\\Http\\Controllers\\Billing\\PaymentController',
            'App\\Billing\\Http\\Controllers\\RechnungAuftragController' => 'App\\Http\\Controllers\\Billing\\RechnungAuftragController',
            'App\\Billing\\Http\\Controllers\\RechnungController' => 'App\\Http\\Controllers\\Billing\\RechnungController',
            'App\\Catalog\\Http\\Controllers\\ProduktController' => 'App\\Http\\Controllers\\Catalog\\ProduktController',
            'App\\Compliance\\Http\\Controllers\\AvvController' => 'App\\Http\\Controllers\\Compliance\\AvvController',
            'App\\Crm\\Http\\Controllers\\CustomerController' => 'App\\Http\\Controllers\\Crm\\CustomerController',
            'App\\Email\\Http\\Controllers\\EmailClientController' => 'App\\Http\\Controllers\\Email\\EmailClientController',
            'App\\Email\\Http\\Controllers\\EmailClientOAuthController' => 'App\\Http\\Controllers\\Email\\EmailClientOAuthController',
            'App\\Email\\Http\\Controllers\\EmailClientSettingsController' => 'App\\Http\\Controllers\\Email\\EmailClientSettingsController',
            'App\\Email\\Http\\Controllers\\EmailSettingsController' => 'App\\Http\\Controllers\\Email\\EmailSettingsController',
            'App\\Email\\Http\\Controllers\\EmailStorageAddOnController' => 'App\\Http\\Controllers\\Email\\EmailStorageAddOnController',
            'App\\Email\\Http\\Controllers\\SupportEmailSettingsController' => 'App\\Http\\Controllers\\Email\\SupportEmailSettingsController',
            'App\\Identity\\Http\\Controllers\\ProfileController' => 'App\\Http\\Controllers\\Identity\\ProfileController',
            'App\\ImportExport\\Http\\Controllers\\ImportExportController' => 'App\\Http\\Controllers\\ImportExport\\ImportExportController',
            'App\\Projectplannung\\Http\\Controllers\\ProjectController' => 'App\\Http\\Controllers\\Projectplannung\\ProjectController',
            'App\\Support\\Http\\Controllers\\SupportController' => 'App\\Http\\Controllers\\Support\\SupportController',
            'App\\TimeTracking\\Http\\Controllers\\TimeEntryController' => 'App\\Http\\Controllers\\TimeTracking\\TimeEntryController',
        ] as $legacy => $current) {
            if (! class_exists($legacy, false)) {
                class_alias($current, $legacy);
            }
        }

        Route::bind('ticket', function ($value) {
            $query = SupportTicket::on(tenancy()->initialized ? 'tenant' : 'central')
                ->whereKey($value);

            if (tenancy()->initialized) {
                $query->withoutGlobalScope('tenant')
                    ->where('tenant_id', tenancy()->tenant->id);
            }

            return $query->firstOrFail();
        });

        Route::bind('auftrag', function ($value) {
            $query = RechnungAuftrag::on(tenancy()->initialized ? 'tenant' : 'central')
                ->withoutGlobalScope('tenant')
                ->whereKey($value);

            return $query->firstOrFail();
        });
    }
}
