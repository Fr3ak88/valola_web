<?php

namespace Tests\Unit;

use App\Models\Billing\Angebot;
use App\Models\Billing\AngebotPosition;
use PHPUnit\Framework\TestCase;

class AngebotTest extends TestCase
{
    public function test_totals_include_position_discounts_and_tax(): void
    {
        $angebot = new Angebot(['status' => Angebot::STATUS_VERSENDET]);
        $angebot->setRelation('positions', collect([
            new AngebotPosition(['menge' => 2, 'einzelpreis' => 100, 'rabatt' => 10, 'steuersatz' => 19]),
            new AngebotPosition(['menge' => 1, 'einzelpreis' => 50, 'rabatt' => 0, 'steuersatz' => 7]),
        ]));

        $this->assertSame(230.0, $angebot->nettobetrag());
        $this->assertSame(37.7, $angebot->steuerbetrag());
        $this->assertSame(267.7, $angebot->bruttobetrag());
    }

    public function test_only_terminal_offer_states_are_final(): void
    {
        $this->assertFalse((new Angebot(['status' => Angebot::STATUS_ANNAHME_AUSSTEHEND]))->isFinal());
        $this->assertTrue((new Angebot(['status' => Angebot::STATUS_ANGENOMMEN]))->isFinal());
        $this->assertTrue((new Angebot(['status' => Angebot::STATUS_WIDERRUFEN]))->isFinal());
    }

    public function test_drafts_and_revoked_offers_can_be_sent(): void
    {
        $this->assertTrue((new Angebot(['status' => Angebot::STATUS_ENTWURF]))->canBeSent());
        $this->assertTrue((new Angebot(['status' => Angebot::STATUS_WIDERRUFEN]))->canBeSent());
        $this->assertFalse((new Angebot(['status' => Angebot::STATUS_ANGENOMMEN]))->canBeSent());
    }
}
