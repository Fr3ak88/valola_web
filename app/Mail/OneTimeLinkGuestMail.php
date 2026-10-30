<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\OneTimeLink\OneTimeLink;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OneTimeLinkGuestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly OneTimeLink $link,
        public readonly Tenant $tenant,
        public readonly string $shareUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                $this->tenant->smtp_from_address ?: (string) config('mail.from.address'),
                $this->tenant->smtp_from_name ?: $this->tenant->company,
            ),
            subject: 'Vertraulicher Link: '.$this->link->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.one-time-link-guest',
            with: [
                'link' => $this->link,
                'tenant' => $this->tenant,
                'shareUrl' => $this->shareUrl,
            ],
        );
    }
}
