<?php

namespace App\Mail;

use App\Models\Billing\Angebot;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AngebotVersendetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Angebot $angebot, public string $url, public string $acceptUrl) {}
    public function envelope(): Envelope { return new Envelope(subject: "Angebot {$this->angebot->angebotsnummer}"); }
    public function content(): Content { return new Content(view: 'emails.angebot-versendet'); }
}
