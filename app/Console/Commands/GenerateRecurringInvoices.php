<?php

namespace App\Console\Commands;

use App\Models\Billing\RechnungAuftrag;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateRecurringInvoices extends Command
{
    protected $signature = 'billing:generate-recurring-invoices';
    protected $description = 'Creates due invoices from recurring orders.';

    public function handle(): int
    {
        $created = 0;

        Tenant::query()->each(function (Tenant $tenant) use (&$created) {
            DB::transaction(function () use ($tenant, &$created) {
                    $orders = RechnungAuftrag::withoutGlobalScope('tenant')->with('positions.produkt')
                        ->where('tenant_id', $tenant->id)
                        ->where('type', RechnungAuftrag::TYP_WIEDERKEHREND)
                        ->where('active', true)
                        ->where('next_generation', '<=', today())
                        ->where(fn ($query) => $query->whereNull('end_date')->orWhere('end_date', '>=', today()))
                        ->lockForUpdate()
                        ->get();

                    foreach ($orders as $order) {
                        if ($order->erstelleRechnung()) {
                            $created++;
                        }
                    }
            });
        });

        $this->info("{$created} recurring invoice(s) created.");
        return self::SUCCESS;
    }
}
