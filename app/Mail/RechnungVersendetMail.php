<?php

namespace App\Mail;

use App\Models\Billing\Rechnung;
use App\Models\Tenant;
use App\Services\Billing\ZugferdService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RechnungVersendetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Rechnung $rechnung,
        public Tenant $tenant,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('billing.invoice_email_subject', ['number' => $this->rechnung->rechnungsnummer]),
        );
    }

    public function content(): Content
    {
        return new Content(htmlString: $this->tenant->uses_custom_templates
            ? app(\App\Services\Billing\TemplateRenderer::class)->invoiceEmail($this->tenant, $this->rechnung)
            : view('emails.rechnung-versendet', ['rechnung' => $this->rechnung, 'tenant' => $this->tenant])->render());
    }

    public function attachments(): array
    {
        $relativePath = $this->rechnung->pdf_path;
        if (! $relativePath) {
            $relativePath = (new ZugferdService($this->tenant))->generatePdf($this->rechnung);
        }
        $absolutePath = storage_path("app/{$relativePath}");

        return [
            \Illuminate\Mail\Mailables\Attachment::fromPath($absolutePath)
                ->as(__('billing.invoice') . "-{$this->rechnung->rechnungsnummer}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
