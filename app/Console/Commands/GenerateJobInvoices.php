<?php

namespace App\Console\Commands;

use App\Http\Controllers\Email\EmailSettingsController;
use App\Mail\RechnungVersendetMail;
use App\Models\Billing\Rechnung;
use App\Models\Crm\Customer;
use App\Models\FieldService\FieldServiceJob;
use App\Models\Maintenance\MaintenanceRequest;
use App\Models\Tenant;
use App\Models\TimeTracking\TimeEntry;
use App\Services\Billing\ZugferdService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GenerateJobInvoices extends Command
{
    protected $signature = 'billing:generate-job-invoices';
    protected $description = 'Creates and sends monthly collective invoices for completed service jobs.';

    public function handle(): int
    {
        $processed = 0;

        Tenant::query()->each(function (Tenant $tenant) use (&$processed) {
            (function () use ($tenant, &$processed) {
                $this->retryPendingDeliveries($tenant, $processed);

                $invoices = DB::transaction(fn () => $this->reserveInvoices($tenant));
                foreach ($invoices as $invoice) {
                    $this->deliver($tenant, $invoice, $processed);
                }
            });
        });

        $this->info("{$processed} job invoice(s) sent.");

        return self::SUCCESS;
    }

    private function reserveInvoices(Tenant $tenant): Collection
    {
        $maintenance = MaintenanceRequest::on('tenant')->where('tenant_id', $tenant->id)->where('status', 'done')->whereNull('billing_invoice_id')->whereNotNull('customer_id')->lockForUpdate()->get();
        $fieldService = FieldServiceJob::on('tenant')->where('tenant_id', $tenant->id)->where('status', 'done')->whereNull('billing_invoice_id')->whereNotNull('customer_id')->lockForUpdate()->get();

        return $maintenance->concat($fieldService)
            ->groupBy('customer_id')
            ->map(fn (Collection $jobs, $customerId) => $this->createInvoice($tenant, (int) $customerId, $jobs))
            ->values();
    }

    private function createInvoice(Tenant $tenant, int $customerId, Collection $jobs): Rechnung
    {
        $customer = Customer::on('tenant')->where('tenant_id', $tenant->id)->findOrFail($customerId);
        $invoice = Rechnung::on('tenant')->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'kunde_name' => $customer->name,
            'kunde_firma' => $customer->company,
            'kunde_email' => $customer->email,
            'kunde_strasse' => $customer->street,
            'kunde_plz' => $customer->zip,
            'kunde_ort' => $customer->city,
            'kunde_land' => $customer->country ?: 'DE',
            'datum' => now()->toDateString(),
            'faelligkeitsdatum' => now()->addDays(14)->toDateString(),
            'leistungsdatum' => now()->toDateString(),
            'status' => Rechnung::STATUS_DRAFT,
            'waehrung' => 'EUR',
            'intern_ref' => 'job-collective-invoice',
            'notizen' => 'Sammelrechnung für erledigte Serviceleistungen.',
        ]);

        $position = 1;
        foreach ($jobs as $job) {
            $this->createJobPositions($invoice, $job, $position);
            $job->update(['billing_invoice_id' => $invoice->id]);
        }

        $invoice->load('positions');
        $invoice->recalculate();
        $invoice->assignRechnungsnummer();
        $invoice->update(['status' => Rechnung::STATUS_BESTAETIGT]);

        return $invoice->fresh();
    }

    private function createJobPositions(Rechnung $invoice, object $job, int &$position): void
    {
        $minutes = $job instanceof MaintenanceRequest
            ? TimeEntry::on('tenant')->where('maintenance_request_id', $job->id)->sum('minutes')
            : TimeEntry::on('tenant')->where('field_service_job_id', $job->id)->sum('minutes');
        $hours = $minutes > 0 ? round($minutes / 60, 2) : (float) $job->billable_quantity;
        $taxRate = (float) $job->billing_tax_rate;
        $discount = (float) $job->billing_discount;

        if ($hours > 0 && (float) $job->hourly_rate > 0) {
            $this->addPosition($invoice, $position++, $job->title, $hours, 'h', (float) $job->hourly_rate, $taxRate, $discount, $this->jobNote($job));
        }

        if ($job instanceof FieldServiceJob && (float) $job->kilometers > 0 && (float) $job->kilometer_rate > 0) {
            $this->addPosition($invoice, $position++, "{$job->title} - Anfahrt", (float) $job->kilometers, 'km', (float) $job->kilometer_rate, $taxRate, $discount);
        }

        foreach ($job->materials()->get() as $material) {
            $this->addPosition($invoice, $position++, $material->description, (float) $material->quantity, $material->unit, (float) $material->unit_price, (float) $material->tax_rate, (float) $material->discount);
        }
    }

    private function addPosition(Rechnung $invoice, int $position, string $description, float $quantity, string $unit, float $price, float $taxRate, float $discount, ?string $notes = null): void
    {
        $net = round($quantity * $price * (1 - $discount / 100), 2);
        $invoice->positions()->create(['position' => $position, 'beschreibung' => $description, 'menge' => $quantity, 'einheit' => $unit, 'einzelpreis' => $price, 'nettobetrag' => $net, 'steuersatz' => $taxRate, 'rabatt' => $discount, 'notizen' => $notes]);
    }

    private function jobNote(object $job): string
    {
        return 'Erledigt am: '.($job->completed_at?->format('d.m.Y') ?? now()->format('d.m.Y'));
    }

    private function retryPendingDeliveries(Tenant $tenant, int &$processed): void
    {
        Rechnung::on('tenant')->where('intern_ref', 'job-collective-invoice')->whereIn('status', [Rechnung::STATUS_BESTAETIGT, 'delivery_failed'])->each(function (Rechnung $invoice) use ($tenant, &$processed) {
            $this->deliver($tenant, $invoice, $processed);
        });
    }

    private function deliver(Tenant $tenant, Rechnung $invoice, int &$processed): void
    {
        if (blank($invoice->kunde_email)) {
            $invoice->update(['status' => 'delivery_failed']);
            return;
        }

        try {
            $pdfPath = (new ZugferdService($tenant))->generatePdf($invoice);
            $invoice->update(['pdf_path' => $pdfPath]);
            $sent = EmailSettingsController::sendFromTenant($tenant, function ($mailer) use ($invoice, $tenant) {
                $mailer->to($invoice->kunde_email)->send(new RechnungVersendetMail($invoice, $tenant));
                return true;
            });

            if (! $sent) {
                $invoice->update(['status' => 'delivery_failed']);
                return;
            }

            $invoice->update(['status' => Rechnung::STATUS_VERSENDET]);
            MaintenanceRequest::on('tenant')->where('billing_invoice_id', $invoice->id)->update(['billed_at' => now()]);
            FieldServiceJob::on('tenant')->where('billing_invoice_id', $invoice->id)->update(['billed_at' => now()]);
            $processed++;
        } catch (\Throwable $exception) {
            report($exception);
            $invoice->update(['status' => 'delivery_failed']);
        }
    }
}
