<?php

namespace App\Mail;

use App\Models\Billing\RechnungAuftrag;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AuftragVersendetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public RechnungAuftrag $auftrag,
        public Tenant $tenant,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('billing.order_email_subject', ['number' => $this->auftrag->auftragsnummer]),
        );
    }

    public function content(): Content
    {
        return new Content(htmlString: $this->tenant->uses_custom_templates
            ? app(\App\Services\Billing\TemplateRenderer::class)->orderEmail($this->tenant, $this->auftrag)
            : view('emails.auftrag-versendet', ['auftrag' => $this->auftrag, 'tenant' => $this->tenant])->render());
    }

    public function attachments(): array
    {
        $html = $this->tenant->uses_custom_templates
            ? app(\App\Services\Billing\TemplateRenderer::class)->orderPdf($this->tenant, $this->auftrag)
            : view($this->auftrag->ist_kleinunternehmer ? 'rechnungen.auftraege.kleinunternehmer-pdf' : 'rechnungen.auftraege.pdf', [
                'auftrag'   => $this->auftrag,
                'tenant'    => $this->tenant,
                'positions' => $this->auftrag->positions,
            ])->render();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHtml($html)
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true)
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'sans-serif')
            ->output();

        $tempFile = tempnam(sys_get_temp_dir(), 'auftrag_');
        file_put_contents($tempFile, $pdf);

        return [
            \Illuminate\Mail\Mailables\Attachment::fromPath($tempFile)
                ->as(__('billing.order') . "-{$this->auftrag->auftragsnummer}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
