<?php

namespace Tests\Unit;

use App\Models\Tenant;
use App\Services\Billing\TemplateRenderer;
use PHPUnit\Framework\TestCase;

class TemplateRendererTest extends TestCase
{
    public function test_blade_source_is_preserved_for_a_tenant_template(): void
    {
        $tenant = new Tenant;
        $tenant->template_settings = ['invoice_pdf_template' => '<h1>{{ $rechnung->rechnungsnummer }}</h1>'];

        $source = (new TemplateRenderer)->source($tenant, 'invoice_pdf');

        $this->assertSame('<h1>{{ $rechnung->rechnungsnummer }}</h1>', $source);
    }

    public function test_html_encoded_source_is_decoded(): void
    {
        $tenant = new Tenant;
        $tenant->template_settings = ['invoice_pdf_template' => '&lt;h1&gt;Rechnung&lt;/h1&gt;'];

        $source = (new TemplateRenderer)->source($tenant, 'invoice_pdf');

        $this->assertSame('<h1>Rechnung</h1>', $source);
    }

    public function test_blade_source_is_treated_as_a_custom_template(): void
    {
        $tenant = new Tenant;
        $tenant->template_settings = ['invoice_pdf_template' => '<h1>{{ $rechnung->rechnungsnummer }}</h1>'];

        $this->assertTrue((new TemplateRenderer)->hasCustomSource($tenant, 'invoice_pdf'));
    }

    public function test_legacy_sender_condition_is_closed(): void
    {
        $method = new \ReflectionMethod(TemplateRenderer::class, 'normalizeLegacyInvoiceSource');
        $source = '@if(!empty($tenant->zip) || !empty($tenant->city)) | {{ $tenant->zip }} {{ $tenant->city }}\n</div>';

        $normalized = $method->invoke(new TemplateRenderer, $source);

        $this->assertStringContainsString('{{ $tenant->city }} @endif', $normalized);
    }
}
