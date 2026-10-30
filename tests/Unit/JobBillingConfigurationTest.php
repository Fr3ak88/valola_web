<?php

namespace Tests\Unit;

use App\Console\Commands\GenerateJobInvoices;
use App\Enums\OrderUnit;
use App\Models\CronJobSetting;
use PHPUnit\Framework\TestCase;

class JobBillingConfigurationTest extends TestCase
{
    public function test_normalizes_billable_order_units(): void
    {
        $this->assertSame(OrderUnit::HOUR, OrderUnit::normalize('Std.'));
        $this->assertSame(OrderUnit::HOUR, OrderUnit::normalize('Stunden'));
        $this->assertSame(OrderUnit::KILOMETER, OrderUnit::normalize('Kilometer'));
        $this->assertSame(OrderUnit::PIECE, OrderUnit::normalize('unknown'));
    }

    public function test_registers_monthly_job_invoice_command(): void
    {
        $definition = CronJobSetting::definitions()['billing-generate-job-invoices'];
        $signature = (new \ReflectionProperty(GenerateJobInvoices::class, 'signature'))->getDefaultValue();

        $this->assertSame('billing:generate-job-invoices', $definition['command']);
        $this->assertSame('lastDayOfMonth', $definition['frequency']);
        $this->assertSame('billing:generate-job-invoices', $signature);
    }
}
