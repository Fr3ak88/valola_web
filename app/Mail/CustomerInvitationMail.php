<?php

namespace App\Mail;

use App\Models\Crm\Customer;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CustomerInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Customer $customer,
        public Tenant $tenant,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                $this->tenant->smtp_from_address ?: config('mail.from.address'),
                $this->tenant->smtp_from_name ?: $this->tenant->company,
            ),
            subject: __('crm.invitation_subject'),
        );
    }

    public function content(): Content
    {
        $domain = $this->tenant->domain;
        $scheme = parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https';

        if (! str_contains($domain, '.')) {
            $appHost = parse_url(config('app.url'), PHP_URL_HOST);
            $domain .= '.'.$appHost;
        }

        return new Content(
            view: 'emails.customer-invitation',
            with: [
                'customer' => $this->customer,
                'tenant' => $this->tenant,
                'invitationUrl' => $scheme.'://'.$domain.'/customer/einladung/'.$this->customer->invite_token,
            ],
        );
    }
}
