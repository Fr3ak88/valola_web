<?php

namespace App\Services\Billing;

use App\Enums\OrderUnit;
use App\Models\Billing\Rechnung;
use horstoeko\zugferd\ZugferdDocumentBuilder;
use horstoeko\zugferd\ZugferdDocumentPdfBuilder;
use horstoeko\zugferd\ZugferdProfiles;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;

class ZugferdService
{
    public function __construct(
        private readonly \App\Models\Tenant $tenant
    ) {}

    public function buildDocument(Rechnung $rechnung): ZugferdDocumentBuilder
    {
        $doc = ZugferdDocumentBuilder::createNew(ZugferdProfiles::PROFILE_XRECHNUNG_3);
        $istKleinunternehmer = $rechnung->ist_kleinunternehmer;
        $steuerbefreiung = __('billing.small_business_vat_exemption');

        // ── Dokument-Info ────────────────────────────────────
        $doc->setDocumentInformation(
            $rechnung->rechnungsnummer,
            '380', // Rechnung (Invoice)
            $rechnung->datum,
            $rechnung->waehrung
        );

        $doc->setDocumentBusinessProcess('urn:fdc:peppol.eu:2017:poacc:billing:01:1.0');

        if ($rechnung->leistungsdatum) {
            $doc->setDocumentBillingPeriod($rechnung->leistungsdatum, $rechnung->leistungsdatum, null);
            $doc->setDocumentSupplyChainEvent($rechnung->leistungsdatum);
        }

        // ── Verkäufer (Seller) ──────────────────────────────
        $ustId = filled($this->tenant->ust_id) ? $this->tenant->ust_id : null;
        $steuernummer = filled($this->tenant->steuernummer) ? $this->tenant->steuernummer : null;

        $doc->setDocumentSeller(
            $this->tenant->company ?? $this->tenant->name,
            // BT-29 is required when no VAT ID is available. A tax number is
            // the available, unambiguous seller identifier for small businesses.
            $ustId ?? $steuernummer,
            null
        );

        $doc->setDocumentSellerAddress(
            $this->tenant->street,
            null,
            null,
            $this->tenant->zip,
            $this->tenant->city,
            $this->tenant->country ?? 'DE'
        );

        if ($ustId) {
            $doc->addDocumentSellerVATRegistrationNumber($ustId);
        }
        if ($steuernummer) {
            $doc->addDocumentSellerTaxNumber($steuernummer);
        }

        // ── Verkäufer-Kontakt (BR-DE-2) ─────────────────────
        if ($this->tenant->name && $this->tenant->phone && $this->tenant->email) {
            $doc->setDocumentSellerContact(
                $this->tenant->name,
                null,
                $this->tenant->phone,
                null,
                $this->tenant->email
            );
        }

        if ($this->tenant->email) {
            $doc->setDocumentSellerCommunication('EM', $this->tenant->email);
        }

        // ── Käufer (Buyer) ──────────────────────────────────
        $buyerName = $rechnung->kunde_firma
            ? ($rechnung->kunde_name ? "{$rechnung->kunde_firma}, {$rechnung->kunde_name}" : $rechnung->kunde_firma)
            : ($rechnung->kunde_name ?? __('billing.customer_fallback'));

        $doc->setDocumentBuyer($buyerName, null, null);

        $doc->setDocumentBuyerAddress(
            $rechnung->kunde_strasse,
            null,
            null,
            $rechnung->kunde_plz,
            $rechnung->kunde_ort,
            $rechnung->kunde_land ?? 'DE'
        );

        if ($rechnung->kunde_steuernummer) {
            $doc->addDocumentBuyerTaxRegistration('FC', $rechnung->kunde_steuernummer);
        }

        if ($rechnung->intern_ref) {
            $doc->setDocumentBuyerReference($rechnung->intern_ref ?: '-');
        }

        if ($rechnung->kunde_email) {
            $doc->setDocumentBuyerCommunication('EM', $rechnung->kunde_email);
        }

        // ── Zahlungsinformation ──────────────────────────────
        $doc->setDocumentGeneralPaymentInformation(null, $this->getPaymentReference($rechnung));

        $ibanToUse = $rechnung->iban ?: $this->tenant->iban;
        $bicToUse  = $rechnung->bic ?: $this->tenant->bic;
        $bankNameToUse = $rechnung->bank_name ?: $this->tenant->bank_name;

        if ($ibanToUse) {
            $doc->addDocumentPaymentMeanToCreditTransfer(
                $ibanToUse,
                $bankNameToUse,
                null,
                $bicToUse,
                $this->getPaymentReference($rechnung)
            );
        }

        $doc->addDocumentPaymentTerm(
            __('billing.payment_terms'),
            $rechnung->faelligkeitsdatum
        );

        // ── Positionen ───────────────────────────────────────
        foreach ($rechnung->positions as $pos) {
            $doc->addNewPosition((string) $pos->position);

            $doc->setDocumentPositionProductDetails(
                $pos->beschreibung
            );

            $doc->setDocumentPositionQuantity(
                (float) $pos->menge,
                $this->mapUnit($pos->einheit)
            );

            $doc->setDocumentPositionNetPrice(
                (float) $pos->einzelpreis,
                1.0,
                $this->mapUnit($pos->einheit)
            );

            $taxAmount = round($pos->nettobetrag * $pos->steuersatz / 100, 2);

            if ($istKleinunternehmer) {
                $doc->addDocumentPositionTax('E', 'VAT', 0, 0, $steuerbefreiung);
            } else {
                $doc->addDocumentPositionTax('S', 'VAT', (float) $pos->steuersatz);
            }

            $doc->setDocumentPositionLineSummationExt(
                $pos->nettobetrag,
                null,
                null,
                null,
                round($pos->nettobetrag + $taxAmount, 2),
                null
            );
        }

        // ── Summen ───────────────────────────────────────────
        if ($istKleinunternehmer) {
            $doc->addDocumentTax('E', 'VAT', $rechnung->nettobetrag, 0, 0, $steuerbefreiung);
        } else {
            $doc->addDocumentTaxSimple('S', 'VAT', $rechnung->nettobetrag, $rechnung->steuerbetrag, (float) $rechnung->steuersatz);
        }

        $doc->setDocumentSummation(
            $rechnung->bruttobetrag,
            $rechnung->bruttobetrag,
            $rechnung->nettobetrag,
            null,
            null,
            $rechnung->nettobetrag,
            $rechnung->steuerbetrag
        );

        return $doc;
    }

    public function generateXml(Rechnung $rechnung): string
    {
        return (string) $this->buildDocument($rechnung);
    }

    public function generatePdf(Rechnung $rechnung): string
    {
        if ($rechnung->ist_kleinunternehmer) {
            return $this->generateKleinunternehmerPdf($rechnung);
        }

        $relativePath = "invoices/{$rechnung->rechnungsnummer}.pdf";
        $absolutePath = storage_path("app/{$relativePath}");

        File::ensureDirectoryExists(dirname($absolutePath));

        $doc = $this->buildDocument($rechnung);

        $renderer = app(TemplateRenderer::class);
        $html = $this->tenant->uses_custom_templates && $renderer->hasCustomSource($this->tenant, 'invoice_pdf')
            ? $renderer->invoicePdf($this->tenant, $rechnung, $this->getPaymentReference($rechnung), $this->generateQrCodeDataUri($rechnung))
            : view('rechnungen.pdf', [
                'rechnung'         => $rechnung,
                'tenant'           => $this->tenant,
                'positions'        => $rechnung->positions,
                'paymentReference' => $this->getPaymentReference($rechnung),
                'qrCodeDataUri'    => $this->generateQrCodeDataUri($rechnung),
            ])->render();

        $pdf = Pdf::loadHtml($html)
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true)
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'sans-serif')
            ->output();

        $docPdf = ZugferdDocumentPdfBuilder::fromPdfString($doc, $pdf);
        $docPdf->generateDocument();
        $docPdf->saveDocument($absolutePath);

        return $relativePath;
    }

    private function generateKleinunternehmerPdf(Rechnung $rechnung): string
    {
        $relativePath = "invoices/{$rechnung->rechnungsnummer}.pdf";
        $absolutePath = storage_path("app/{$relativePath}");

        File::ensureDirectoryExists(dirname($absolutePath));
        $renderer = app(TemplateRenderer::class);
        $html = $this->tenant->uses_custom_templates && $renderer->hasCustomSource($this->tenant, 'invoice_pdf')
            ? $renderer->invoicePdf($this->tenant, $rechnung, $this->getPaymentReference($rechnung), $this->generateQrCodeDataUri($rechnung))
            : view('rechnungen.kleinunternehmer-pdf', [
                'rechnung' => $rechnung,
                'tenant' => $this->tenant,
                'positions' => $rechnung->positions,
                'paymentReference' => $this->getPaymentReference($rechnung),
                'qrCodeDataUri' => $this->generateQrCodeDataUri($rechnung),
            ])->render();
        $pdf = Pdf::loadHtml($html)->setPaper('a4')->setOption('isFontSubsettingEnabled', true)->setOption('isRemoteEnabled', false)->setOption('defaultFont', 'sans-serif')->output();
        $docPdf = ZugferdDocumentPdfBuilder::fromPdfString($this->buildDocument($rechnung), $pdf);
        $docPdf->generateDocument();
        $docPdf->saveDocument($absolutePath);

        return $relativePath;
    }

    public function generateStornoPdf(Rechnung $storno): string
    {
        $originalRechnung = $storno->stornoVon;
        $relativePath = "invoices/{$storno->rechnungsnummer}.pdf";
        $absolutePath = storage_path("app/{$relativePath}");

        File::ensureDirectoryExists(dirname($absolutePath));

        $html = view('rechnungen.storno-pdf', [
            'rechnung'         => $storno,
            'originalRechnung' => $originalRechnung,
            'tenant'           => $this->tenant,
            'positions'        => $storno->positions,
        ])->render();

        $pdf = Pdf::loadHtml($html)
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true)
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'sans-serif')
            ->output();

        file_put_contents($absolutePath, $pdf);

        return $relativePath;
    }

    private function mapUnit(string $unit): string
    {
        return match (OrderUnit::normalize($unit)) {
            OrderUnit::HOUR => 'HUR',
            OrderUnit::KILOMETER => 'KMT',
            OrderUnit::PIECE => match (strtolower($unit)) {
            'kg'                          => 'KGM',
            'g'                           => 'GRM',
            'm', 'meter'                  => 'MTR',
            'cm'                          => 'CMT',
            'l', 'liter'                  => 'LTR',
            'ml'                          => 'MLT',
            default                       => 'C62',
            },
        };
    }

    public function getPaymentReference(Rechnung $rechnung): string
    {
        return $rechnung->intern_ref ?: $rechnung->rechnungsnummer;
    }

    public function generateQrCodeDataUri(Rechnung $rechnung): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $payload = $this->buildGiroPayload($rechnung);

        $qrCode = new QrCode(
            data: $payload,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Low,
            size: 200,
            margin: 10,
        );

        $result = (new PngWriter())->write($qrCode);

        return 'data:' . $result->getMimeType() . ';base64,' . base64_encode($result->getString());
    }

    private function buildGiroPayload(Rechnung $rechnung): string
    {
        // $reference = $this->getPaymentReference($rechnung);
        $amountNumeric = number_format((float) $rechnung->bruttobetrag, 2, '.', '');

        // Normalize creditor name, IBAN and BIC
        $creditor = substr(($this->tenant->name) ?? '', 0, 70);
        $iban = $this->tenant->iban ? preg_replace('/\s+/', '', strtoupper($this->tenant->iban)) : '';
        $bic = $this->tenant->bic ? preg_replace('/\s+/', '', strtoupper($this->tenant->bic)) : '';

        // Use version 001 (more widely supported)
            // Correct GiroCode order: BIC, Creditor name, IBAN, Amount, Purpose, Remittance
            $giro = [
                'BCD',
                '001',
                '1',
                'SCT',
                $bic,
                $creditor,
                $iban,
                'EUR' . $amountNumeric,
                '', // purpose (optional)
                substr($rechnung->rechnungsnummer, 0, 140),
            ];

        // Ensure explicit empty lines are preserved and use CRLF line endings (some banks expect CRLF)
        return implode("\r\n", $giro) . "\r\n";
    }
}
