<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Billing\Rechnung;
use App\Models\Billing\RechnungAuftrag;
use App\Services\Billing\TemplateRenderer;
use App\Services\Billing\ZugferdService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TemplateSettingsController extends Controller
{
    public function edit()
    {
        $tenant = auth()->user()->tenant;
        $invoice = Rechnung::where('tenant_id', $tenant->id)->with('positions')->latest('date')->first();
        $order = RechnungAuftrag::where('tenant_id', $tenant->id)->with('positions')->latest('startdatum')->first();
        $invoicePreview = $this->previewData($invoice, false);
        if ($invoicePreview) {
            $zugferd = new ZugferdService($tenant);
            $invoicePreview['paymentReference'] = $zugferd->getPaymentReference($invoice);
            $invoicePreview['qrCode'] = $zugferd->generateQrCodeDataUri($invoice);
        }

        return view('settings.templates.edit', [
            'tenant' => $tenant,
            'previewData' => [
                'invoice' => $invoicePreview,
                'order' => $this->previewData($order, true),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'uses_custom_templates' => 'required|boolean',
            'primary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'text_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'font_size' => 'nullable|integer|min:8|max:14',
            'invoice_note' => 'nullable|string|max:1000',
            'order_note' => 'nullable|string|max:1000',
            'invoice_email_intro' => 'nullable|string|max:1000',
            'order_email_intro' => 'nullable|string|max:1000',
            'email_footer' => 'nullable|string|max:1000',
            'invoice_pdf_template' => 'nullable|string|max:50000',
            'order_pdf_template' => 'nullable|string|max:50000',
            'invoice_email_template' => 'nullable|string|max:50000',
            'order_email_template' => 'nullable|string|max:50000',
            'logo' => 'nullable|image|max:2048',
        ]);

        $tenant = auth()->user()->tenant;
        $settings = $tenant->template_settings ?? [];

        if ($data['uses_custom_templates'] && ! $tenant->uses_custom_templates) {
            $renderer = app(TemplateRenderer::class);
            foreach (['invoice_pdf', 'order_pdf', 'invoice_email', 'order_email'] as $type) {
                $key = "{$type}_template";
                $data[$key] = filled($data[$key] ?? null) ? $data[$key] : $renderer->defaultSource($type);
            }
        }

        if ($request->hasFile('logo')) {
            if (! empty($settings['logo_path'])) {
                Storage::disk('local')->delete($settings['logo_path']);
            }

            $settings['logo_path'] = $request->file('logo')->store("tenant-templates/{$tenant->id}", 'local');
        }

        foreach (['primary_color', 'text_color', 'font_size', 'invoice_note', 'order_note', 'invoice_email_intro', 'order_email_intro', 'email_footer', 'invoice_pdf_template', 'order_pdf_template', 'invoice_email_template', 'order_email_template'] as $key) {
            $settings[$key] = $data[$key] ?? null;
        }

        $tenant->update([
            'uses_custom_templates' => (bool) $data['uses_custom_templates'],
            'template_settings' => $settings,
        ]);

        return back()->with('success', 'Druck- und E-Mail-Vorlagen gespeichert.');
    }

    private function previewData(Rechnung|RechnungAuftrag|null $document, bool $isOrder): ?array
    {
        if (! $document) {
            return null;
        }

        $netTotal = $isOrder ? $document->nettobetrag() : $document->nettobetrag;
        $grossTotal = $isOrder ? $document->bruttobetrag() : $document->bruttobetrag;
        $taxTotal = $isOrder ? $document->steuerbetrag() : $document->steuerbetrag;
        $recipient = array_filter([
            $document->kunde_firma,
            $document->kunde_name,
            $document->kunde_strasse,
            trim("{$document->kunde_plz} {$document->kunde_ort}"),
        ]);

        $items = $document->positions->map(function ($position) use ($isOrder): string {
            $total = $isOrder
                ? $position->menge * $position->einzelpreis * (1 - $position->rabatt / 100)
                : $position->nettobetrag;

            return '<tr><td>' . e($position->beschreibung) . '</td><td style="text-align:right">'
                . number_format($position->menge, 2, ',', '.') . ' ' . e($position->einheit)
                . '</td><td style="text-align:right">' . number_format($total, 2, ',', '.') . ' EUR</td></tr>';
        })->implode('');
        $firstPosition = $document->positions->first();

        return [
            'number' => $isOrder ? $document->auftragsnummer : $document->rechnungsnummer,
            'date' => ($isOrder ? $document->startdatum : $document->datum)?->format('d.m.Y'),
            'dueDate' => $document->faelligkeitsdatum?->format('d.m.Y') ?? '',
            'serviceDate' => $document->leistungsdatum?->format('d.m.Y') ?? '',
            'recipient' => implode('<br>', array_map(e(...), $recipient)),
            'items' => '<table><thead><tr><th>Beschreibung</th><th style="text-align:right">Menge</th><th style="text-align:right">Betrag</th></tr></thead><tbody>' . $items . '</tbody></table>',
            'netTotal' => number_format($netTotal, 2, ',', '.') . ' EUR',
            'grossTotal' => number_format($grossTotal, 2, ',', '.') . ' EUR',
            'taxTotal' => number_format($taxTotal, 2, ',', '.') . ' EUR',
            'taxRate' => number_format($document->steuersatz ?? $firstPosition?->steuersatz ?? 0, 0, ',', '.') . '%',
            'note' => e($document->notizen ?? ''),
            'bankName' => e($document->bank_name ?? ''),
            'iban' => e($document->iban ?? ''),
            'bic' => e($document->bic ?? ''),
            'recipientCompany' => e($document->kunde_firma ?? ''),
            'recipientName' => e($document->kunde_name ?? ''),
            'recipientStreet' => e($document->kunde_strasse ?? ''),
            'recipientZip' => e($document->kunde_plz ?? ''),
            'recipientCity' => e($document->kunde_ort ?? ''),
            'itemDescription' => e($firstPosition?->beschreibung ?? ''),
            'itemPosition' => e($firstPosition?->position ?? ''),
            'itemQuantity' => $firstPosition ? number_format($firstPosition->menge, 2, ',', '.') . ' ' . e($firstPosition->einheit) : '',
            'itemUnit' => e($firstPosition?->einheit ?? ''),
            'itemUnitPrice' => $firstPosition ? number_format($firstPosition->einzelpreis, 2, ',', '.') . ' EUR' : '',
            'itemTaxRate' => number_format($firstPosition?->steuersatz ?? 0, 0, ',', '.') . '%',
            'itemDiscount' => number_format($firstPosition?->rabatt ?? 0, 0, ',', '.') . '%',
            'itemNote' => e($firstPosition?->notizen ?? ''),
        ];
    }
}
