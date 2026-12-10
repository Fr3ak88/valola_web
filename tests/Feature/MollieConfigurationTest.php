<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Billing\MollieConfiguration;
use Illuminate\Http\Request;
use Tests\TestCase;

class MollieConfigurationTest extends TestCase
{
    public function test_mollie_is_disabled_without_complete_configuration(): void
    {
        config()->set('mollie.enabled', true);
        config()->set('mollie.key', 'test_key');
        config()->set('mollie.webhook_token', null);

        $this->assertFalse(app(MollieConfiguration::class)->isEnabled());
    }

    public function test_webhook_token_must_match_the_configured_secret(): void
    {
        config()->set('mollie.enabled', true);
        config()->set('mollie.key', 'test_key');
        config()->set('mollie.webhook_token', 'webhook-secret');

        $configuration = app(MollieConfiguration::class);

        $this->assertTrue($configuration->hasValidWebhookToken(Request::create('/?token=webhook-secret', 'POST')));
        $this->assertFalse($configuration->hasValidWebhookToken(Request::create('/?token=invalid', 'POST')));
    }
}
