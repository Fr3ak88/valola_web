<?php

namespace App\Services\Billing;

use App\Models\Billing\Rechnung;
use App\Models\Billing\RechnungAuftrag;
use App\Models\Tenant;
use Illuminate\Support\Facades\Blade;

class TemplateRenderer
{
    public function invoicePdf(Tenant $tenant, Rechnung $rechnung, ?string $paymentReference = null, ?string $qrCodeDataUri = null): string
    {
        return $this->render($tenant, 'invoice_pdf', [
            '{document_title}' => 'Rechnung',
            '{document_number}' => $rechnung->rechnungsnummer,
            '{document_date}' => $rechnung->datum?->format('d.m.Y'),
            '{recipient}' => $this->recipient($rechnung),
            '{items}' => $this->items($rechnung->positions),
            '{net_total}' => $this->money($rechnung->nettobetrag),
            '{gross_total}' => $this->money($rechnung->bruttobetrag),
            '{note}' => e($tenant->template_settings['invoice_note'] ?? ''),
        ], [
            'rechnung' => $rechnung,
            'tenant' => $tenant,
            'positions' => $rechnung->positions,
            'paymentReference' => $paymentReference,
            'qrCodeDataUri' => $qrCodeDataUri,
        ]);
    }

    public function orderPdf(Tenant $tenant, RechnungAuftrag $auftrag): string
    {
        return $this->render($tenant, 'order_pdf', [
            '{document_title}' => 'Auftrag',
            '{document_number}' => $auftrag->auftragsnummer,
            '{document_date}' => $auftrag->startdatum?->format('d.m.Y'),
            '{recipient}' => $this->recipient($auftrag),
            '{items}' => $this->items($auftrag->positions),
            '{net_total}' => $this->money($auftrag->nettobetrag()),
            '{gross_total}' => $this->money($auftrag->bruttobetrag()),
            '{note}' => e($tenant->template_settings['order_note'] ?? ''),
        ], [
            'auftrag' => $auftrag,
            'tenant' => $tenant,
            'positions' => $auftrag->positions,
        ]);
    }

    public function invoiceEmail(Tenant $tenant, Rechnung $rechnung): string
    {
        return $this->render($tenant, 'invoice_email', [
            '{document_title}' => 'Rechnung',
            '{document_number}' => $rechnung->rechnungsnummer,
            '{document_date}' => $rechnung->datum?->format('d.m.Y'),
            '{recipient}' => $this->recipient($rechnung),
            '{items}' => $this->items($rechnung->positions),
            '{net_total}' => $this->money($rechnung->nettobetrag),
            '{gross_total}' => $this->money($rechnung->bruttobetrag),
            '{greeting}' => e(__('billing.greeting', ['name' => $rechnung->kunde_name ?: $rechnung->kunde_firma ?: __('billing.customer_fallback')])),
            '{note}' => e($tenant->template_settings['invoice_email_intro'] ?? ''),
        ], ['rechnung' => $rechnung, 'tenant' => $tenant, 'positions' => $rechnung->positions]);
    }

    public function orderEmail(Tenant $tenant, RechnungAuftrag $auftrag): string
    {
        return $this->render($tenant, 'order_email', [
            '{document_title}' => 'Auftrag',
            '{document_number}' => $auftrag->auftragsnummer,
            '{document_date}' => $auftrag->startdatum?->format('d.m.Y'),
            '{recipient}' => $this->recipient($auftrag),
            '{items}' => $this->items($auftrag->positions),
            '{net_total}' => $this->money($auftrag->nettobetrag()),
            '{gross_total}' => $this->money($auftrag->bruttobetrag()),
            '{greeting}' => e(__('billing.greeting', ['name' => $auftrag->kunde_name ?: $auftrag->kunde_firma ?: __('billing.customer_fallback')])),
            '{note}' => e($tenant->template_settings['order_email_intro'] ?? ''),
        ], ['auftrag' => $auftrag, 'tenant' => $tenant, 'positions' => $auftrag->positions]);
    }

    public function source(Tenant $tenant, string $type): string
    {
        $source = $tenant->template_settings["{$type}_template"] ?? null;

        if (! filled($source)) {
            return $this->defaultSource($type);
        }

        return html_entity_decode($source, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public function hasCustomSource(Tenant $tenant, string $type): bool
    {
        $source = $tenant->template_settings["{$type}_template"] ?? null;

        return filled($source);
    }

    private function containsBladeSyntax(string $source): bool
    {
        return preg_match('/\{\{[\s\S]*?\}\}|\{!![\s\S]*?!!\}|<\?(?:php|=)?|@(?:php|if|elseif|else|endif|foreach|endforeach|for|endfor|while|endwhile|include|extends|section|endsection|yield|csrf|method)\b/', $source) === 1;
    }

    private function render(Tenant $tenant, string $type, array $values, array $bladeData = []): string
    {
        $settings = $tenant->template_settings ?? [];
        $logo = '';
        if (! empty($settings['logo_path'])) {
            $path = storage_path('app/' . $settings['logo_path']);
            if (is_file($path)) {
                $logo = '<img src="data:' . mime_content_type($path) . ';base64,' . base64_encode(file_get_contents($path)) . '" alt="Logo" style="max-height:55px;max-width:220px">';
            }
        }

        $source = $this->normalizeLegacyInvoiceSource($this->source($tenant, $type));
        $replacements = array_merge($values, [
            '{company}' => e($tenant->company ?: $tenant->name),
            '{company_address}' => nl2br(e(collect([$tenant->street, trim("{$tenant->zip} {$tenant->city}"), $tenant->country])->filter()->implode("\n"))),
            '{email_footer}' => nl2br(e($settings['email_footer'] ?? $tenant->company ?: $tenant->name)),
            '{logo}' => $logo,
        ]);

        // A PDF source in an email field contains CSS such as @page, which Blade
        // interprets as a directive. Use the matching email fallback instead.
        if (str_ends_with($type, '_email') && preg_match('/@page\s*\{/i', $source)) {
            $source = $this->defaultSource($type);
        } elseif ($this->containsBladeSyntax($source)) {
            try {
                return Blade::render($source, $bladeData);
            } catch (\Throwable) {
                $source = $this->defaultSource($type);
            }
        }

        return strtr($source, $replacements);
    }

    private function normalizeLegacyInvoiceSource(string $source): string
    {
        // An earlier invoice editor saved this conditional without its closing
        // directive. Preserve existing tenant templates while making them valid Blade.
        return preg_replace(
            '/(@if\s*\(\s*!empty\s*\(\s*\$tenant->zip\s*\)\s*\|\|\s*!empty\s*\(\s*\$tenant->city\s*\)\s*\)\s*\|\s*\{\{\s*\$tenant->zip\s*\}\}\s*\{\{\s*\$tenant->city\s*\}\})(?!\s*@endif)/',
            '$1 @endif',
            $source,
        ) ?? $source;
    }

    private function recipient(object $document): string
    {
        return nl2br(e(collect([$document->kunde_firma, $document->kunde_name, $document->kunde_strasse, trim("{$document->kunde_plz} {$document->kunde_ort}")])->filter()->implode("\n")));
    }

    private function items(iterable $positions): string
    {
        $rows = '';
        foreach ($positions as $position) {
            $total = $position->nettobetrag ?? ($position->menge * $position->einzelpreis * (1 - $position->rabatt / 100));
            $rows .= '<tr><td>' . e($position->beschreibung) . '</td><td style="text-align:right">' . e(number_format($position->menge, 2, ',', '.')) . ' ' . e($position->einheit) . '</td><td style="text-align:right">' . $this->money($total) . '</td></tr>';
        }

        return '<table><thead><tr><th>Beschreibung</th><th style="text-align:right">Menge</th><th style="text-align:right">Betrag</th></tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    private function money(float|int|null $value): string
    {
        return number_format($value ?? 0, 2, ',', '.') . ' EUR';
    }

    public function defaultSource(string $type): string
    {
        $greeting = str_ends_with($type, '_email') ? "        <p>{greeting}</p>\n" : '';

        return <<<HTML
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <style>
        body { margin:0; color:#222; font:14px/1.5 Arial,sans-serif; }
        .container { max-width:720px; margin:0 auto; padding:32px; }
        .header { margin-bottom:28px; padding-bottom:16px; border-bottom:2px solid #01696f; }
        .header img { max-height:55px; max-width:220px; margin-bottom:12px; }
        h1 { margin:0; color:#01696f; font-size:24px; }
        .recipient { margin:24px 0; }
        table { width:100%; border-collapse:collapse; margin:24px 0; }
        th, td { padding:8px; border-bottom:1px solid #ddd; text-align:left; }
        .totals { margin-left:auto; width:220px; }
        .footer { margin-top:32px; padding-top:16px; border-top:1px solid #ddd; color:#666; font-size:12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">{logo}<h1>{document_title}</h1><div>{document_number} vom {document_date}</div></div>
        <div class="recipient">{recipient}</div>
{$greeting}
        <p>{note}</p>
        {items}
        <table class="totals"><tr><th>Netto</th><td>{net_total}</td></tr><tr><th>Gesamt</th><td>{gross_total}</td></tr></table>
        <div class="footer">{email_footer}</div>
    </div>
</body>
</html>
HTML;
    }

}
