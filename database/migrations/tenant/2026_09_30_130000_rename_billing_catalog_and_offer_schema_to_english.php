<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'rechnungen' => 'invoices',
        'rechnung_positions' => 'invoice_positions',
        'rechnung_auftraege' => 'orders',
        'rechnung_auftrag_positions' => 'order_positions',
        'produkts' => 'products',
        'angebote' => 'offers',
        'angebot_positions' => 'offer_positions',
        'angebots_versionen' => 'offer_versions',
        'angebots_ereignisse' => 'offer_events',
    ];

    private const COLUMNS = [
        'invoices' => [
            'rechnungsnummer' => 'invoice_number', 'rechnung_auftrag_id' => 'order_id',
            'kunde_name' => 'customer_name', 'kunde_firma' => 'customer_company', 'kunde_email' => 'customer_email',
            'kunde_strasse' => 'customer_street', 'kunde_plz' => 'customer_zip', 'kunde_ort' => 'customer_city',
            'kunde_land' => 'customer_country', 'kunde_steuernummer' => 'customer_tax_number',
            'datum' => 'date', 'faelligkeitsdatum' => 'due_date', 'leistungsdatum' => 'service_date',
            'bezahldatum' => 'paid_at', 'mahnungen_count' => 'reminders_count', 'mahnung_notizen' => 'reminder_notes',
            'waehrung' => 'currency', 'nettobetrag' => 'net_amount', 'steuerbetrag' => 'tax_amount',
            'bruttobetrag' => 'gross_amount', 'steuersatz' => 'tax_rate', 'notizen' => 'notes',
            'storno_von_id' => 'cancellation_of_id', 'storno_pdf_path' => 'cancellation_pdf_path',
            'ist_storno' => 'is_cancellation', 'ist_kleinunternehmer' => 'is_small_business',
        ],
        'invoice_positions' => [
            'rechnung_id' => 'invoice_id', 'beschreibung' => 'description', 'menge' => 'quantity',
            'einheit' => 'unit', 'einzelpreis' => 'unit_price', 'nettobetrag' => 'net_amount',
            'steuersatz' => 'tax_rate', 'rabatt' => 'discount', 'notizen' => 'notes',
        ],
        'orders' => [
            'auftragsnummer' => 'order_number', 'bezeichnung' => 'description', 'kunde_name' => 'customer_name',
            'kunde_firma' => 'customer_company', 'kunde_email' => 'customer_email', 'kunde_strasse' => 'customer_street',
            'kunde_plz' => 'customer_zip', 'kunde_ort' => 'customer_city', 'kunde_land' => 'customer_country',
            'kunde_steuernummer' => 'customer_tax_number', 'typ' => 'type', 'intervall' => 'interval',
            'faelligkeit_tage' => 'due_days', 'steuersatz' => 'tax_rate', 'notizen' => 'notes',
            'startdatum' => 'start_date', 'enddatum' => 'end_date', 'naechste_erstellung' => 'next_generation',
            'letzte_erstellung' => 'last_generated', 'erstellt_count' => 'generated_count', 'aktiv' => 'active',
            'ist_kleinunternehmer' => 'is_small_business',
        ],
        'order_positions' => [
            'rechnung_auftrag_id' => 'order_id', 'beschreibung' => 'description', 'menge' => 'quantity',
            'einheit' => 'unit', 'einzelpreis' => 'unit_price', 'steuersatz' => 'tax_rate',
            'rabatt' => 'discount', 'notizen' => 'notes',
        ],
        'products' => [
            'artikelnummer' => 'article_number', 'beschreibung' => 'description', 'kurzbeschreibung' => 'short_description',
            'einzelpreis' => 'unit_price', 'steuersatz' => 'tax_rate', 'einheit' => 'unit', 'gewicht' => 'weight',
            'laenge' => 'length', 'breite' => 'width', 'hoehe' => 'height', 'produktart' => 'product_type',
            'ertragskonto' => 'revenue_account',
        ],
        'offers' => [
            'angebotsnummer' => 'offer_number', 'kunde_name' => 'customer_name', 'kunde_firma' => 'customer_company',
            'kunde_email' => 'customer_email', 'kunde_strasse' => 'customer_street', 'kunde_plz' => 'customer_zip',
            'kunde_ort' => 'customer_city', 'kunde_land' => 'customer_country', 'notizen' => 'notes',
            'gueltig_bis' => 'valid_until', 'ist_kleinunternehmer' => 'is_small_business', 'rechnung_auftrag_id' => 'order_id',
        ],
        'offer_positions' => [
            'angebot_id' => 'offer_id', 'beschreibung' => 'description', 'menge' => 'quantity', 'einheit' => 'unit',
            'einzelpreis' => 'unit_price', 'steuersatz' => 'tax_rate', 'rabatt' => 'discount', 'notizen' => 'notes',
        ],
        'offer_versions' => ['angebot_id' => 'offer_id', 'archiviert_am' => 'archived_at'],
        'offer_events' => [
            'angebot_id' => 'offer_id', 'angebots_version_id' => 'offer_version_id', 'typ' => 'type',
            'bestaetigt_am' => 'confirmed_at', 'daten' => 'data', 'ereignet_am' => 'occurred_at',
        ],
    ];

    public function up(): void
    {
        foreach (self::TABLES as $old => $new) {
            if (Schema::hasTable($old) && ! Schema::hasTable($new)) {
                Schema::rename($old, $new);
            }
        }

        foreach (self::COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $old => $new) {
                if (Schema::hasColumn($table, $old) && ! Schema::hasColumn($table, $new)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->renameColumn($old, $new));
                }
            }
        }
    }

    public function down(): void
    {
        // This data-preserving production migration intentionally has no rollback.
    }
};
