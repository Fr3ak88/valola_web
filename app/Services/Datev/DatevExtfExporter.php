<?php

declare(strict_types=1);

namespace App\Services\Datev;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class DatevExtfExporter
{
    /**
     * @param  iterable<object>  $invoices
     * @param  array{chart_of_accounts: string, advisor_number: string, client_number: string, account_length: int, receivable_account: string, revenue_account: string, tax_key: string}  $settings
     */
    public function export(iterable $invoices, array $settings): string
    {
        $invoices = $invoices instanceof Collection ? $invoices : collect($invoices);
        $this->validateInvoices($invoices);

        $csv = $this->csvRow($this->fileHeader($settings, $invoices));
        $csv .= $this->csvRow($this->bookingHeader());

        foreach ($invoices as $invoice) {
            $csv .= $this->csvRow([
                $this->amount($invoice->bruttobetrag),
                'S',
                '',
                '',
                '',
                '',
                $settings['receivable_account'],
                $settings['revenue_account'],
                $settings['tax_key'],
                $this->date($invoice->datum, 'dm'),
                $invoice->rechnungsnummer,
                '',
                '',
                trim('Rechnung '.$invoice->rechnungsnummer.' '.$invoice->kunde_name),
            ]);
        }

        return $csv;
    }

    /** @param Collection<int, object> $invoices */
    private function validateInvoices(Collection $invoices): void
    {
        $errors = [];

        if ($invoices->isEmpty()) {
            $errors['invoices'][] = 'Für den gewählten Export stehen keine exportierbaren Rechnungen bereit.';
        }

        foreach ($invoices as $invoice) {
            if (blank($invoice->rechnungsnummer)) {
                $errors['invoices'][] = 'Eine Rechnung ohne Rechnungsnummer kann nicht exportiert werden.';
            }
            if (! $invoice->datum instanceof CarbonInterface) {
                $errors['invoices'][] = 'Die Rechnung '.$invoice->rechnungsnummer.' hat kein gültiges Belegdatum.';
            }
            if (! is_numeric($invoice->bruttobetrag)) {
                $errors['invoices'][] = 'Die Rechnung '.$invoice->rechnungsnummer.' hat keinen gültigen Bruttobetrag.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @param array<string, string|int> $settings @param Collection<int, object> $invoices @return list<string|int> */
    private function fileHeader(array $settings, Collection $invoices): array
    {
        $dates = $invoices->map(fn (object $invoice): CarbonInterface => $invoice->datum);

        return [
            'EXTF', '700', '21', 'Buchungsstapel', '12', now()->format('YmdHis'), '', '', '',
            $settings['advisor_number'], $settings['client_number'], $this->date($dates->min(), 'Ymd'),
            $settings['account_length'], $this->date($dates->min(), 'Ymd'), $this->date($dates->max(), 'Ymd'),
            'Rechnungsexport '.$settings['chart_of_accounts'], '', '', '', '', 'EUR', '', '', '', '', '', '', '', '', '',
        ];
    }

    /** @return list<string> */
    private function bookingHeader(): array
    {
        return [
            'Umsatz (ohne Soll/Haben-Kz)', 'Soll/Haben-Kennzeichen', 'WKZ Umsatz', 'Kurs', 'Basis-Umsatz', 'WKZ Basis-Umsatz',
            'Konto', 'Gegenkonto (ohne BU-Schlüssel)', 'BU-Schlüssel', 'Belegdatum', 'Belegfeld 1', 'Belegfeld 2', 'Skonto', 'Buchungstext',
        ];
    }

    private function amount(mixed $amount): string
    {
        return number_format((float) $amount, 2, ',', '');
    }

    private function date(CarbonInterface $date, string $format): string
    {
        return $date->format($format);
    }

    /** @param list<string|int> $values */
    private function csvRow(array $values): string
    {
        return implode(';', array_map(
            static fn (string|int $value): string => '"'.str_replace('"', '""', (string) $value).'"',
            $values,
        ))."\r\n";
    }
}
