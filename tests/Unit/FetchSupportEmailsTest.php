<?php

namespace Tests\Unit;

use App\Console\Commands\FetchSupportEmails;
use PHPUnit\Framework\TestCase;

class FetchSupportEmailsTest extends TestCase
{
    public function test_extracts_ticket_ids_from_current_and_legacy_reply_subjects(): void
    {
        $method = new \ReflectionMethod(FetchSupportEmails::class, 'extractTicketId');
        $method->setAccessible(true);
        $command = new FetchSupportEmails;

        $this->assertSame(42, $method->invoke($command, '[Ticket #42] Anfrage'));
        $this->assertSame(42, $method->invoke($command, 'Re: Support-Ticket #42 - Anfrage'));
        $this->assertNull($method->invoke($command, 'Allgemeine Anfrage'));
    }
}
