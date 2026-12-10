<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Datev\DatevExtfExporter;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class DatevExtfExporterTest extends TestCase
{
    public function test_exports_an_extf_booking_record_with_configured_accounts(): void
    {
        $invoice = (object) [
            'rechnungsnummer' => 'RE-2026-0001',
            'datum' => Carbon::parse('2026-12-10'),
            'bruttobetrag' => '119.00',
            'kunde_name' => 'Muster GmbH',
        ];

        $csv = (new DatevExtfExporter)->export([$invoice], [
            'chart_of_accounts' => 'SKR03',
            'advisor_number' => '12345',
            'client_number' => '678',
            'account_length' => 4,
            'receivable_account' => '1400',
            'revenue_account' => '8400',
            'tax_key' => '3',
        ]);

        $lines = preg_split('/\r\n|\r|\n/', trim($csv));

        self::assertCount(3, $lines);
        self::assertStringContainsString('"EXTF";"700";"21";"Buchungsstapel"', $lines[0]);
        self::assertCount(30, str_getcsv($lines[0], ';', '"', ''));
        self::assertStringContainsString('"Umsatz (ohne Soll/Haben-Kz)"', $lines[1]);
        self::assertSame('"119,00";"S";"";"";"";"";"1400";"8400";"3";"1012";"RE-2026-0001";"";"";"Rechnung RE-2026-0001 Muster GmbH"', $lines[2]);
    }
}
