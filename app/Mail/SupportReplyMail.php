<?php

namespace App\Mail;

use App\Models\Support\SupportMessage;
use App\Models\Support\SupportTicket;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SupportReplyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public SupportTicket $ticket,
        public SupportMessage $message,
        public Tenant $tenant,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('support.reply_subject', ['id' => $this->ticket->id, 'subject' => $this->ticket->subject]),
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: view('emails.support-reply', [
                'ticket'   => $this->ticket,
                'message'  => $this->message,
                'tenant'   => $this->tenant,
            ])->render(),
        );
    }
}
