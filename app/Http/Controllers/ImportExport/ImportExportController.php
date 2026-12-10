<?php

namespace App\Http\Controllers\ImportExport;

use App\Http\Requests\ImportExport\ExportDatevRequest;
use App\Models\Billing\Rechnung;
use App\Models\Billing\RechnungAuftrag;
use App\Models\Catalog\Produkt;
use App\Models\Crm\Customer;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Datev\DatevExtfExporter;

class ImportExportController extends Controller
{
    private const FIELDS = [
        'customers' => ['external_id', 'kundennummer', 'name', 'email', 'phone', 'company', 'street', 'zip', 'city', 'country'],
        'products' => ['external_id', 'artikelnummer', 'name', 'beschreibung', 'ean', 'einzelpreis', 'steuersatz', 'einheit', 'status'],
        'orders' => ['external_id', 'customer_email', 'bezeichnung', 'typ', 'intervall', 'faelligkeit_tage', 'startdatum', 'artikelnummer', 'beschreibung', 'menge', 'einzelpreis', 'steuersatz'],
    ];

    public function index(Request $request)
    {
        if ($request->boolean('cancel')) {
            session()->forget('import_preview');
        }

        return view('settings.import-export.index', ['preview' => session('import_preview')]);
    }

    public function preview(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:customers,products,orders',
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $handle = fopen($data['file']->getRealPath(), 'r');
        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        $headers = fgetcsv($handle, 0, $delimiter);
        $headers = array_map(fn ($header) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $header)), $headers ?: []);
        $rows = [];

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (array_filter($row, fn ($value) => trim((string) $value) !== '') === []) {
                continue;
            }
            $rows[] = array_pad($row, count($headers), null);
            if (count($rows) > 1000) {
                return back()->withErrors(['file' => 'Maximal 1.000 Zeilen pro Import möglich.']);
            }
        }
        fclose($handle);

        if ($headers === [] || $rows === []) {
            return back()->withErrors(['file' => 'Die CSV-Datei enthält keine Datenzeilen.']);
        }

        $preview = [
            'type' => $data['type'],
            'headers' => $headers,
            'rows' => $rows,
            'mapping' => array_combine($headers, array_map(fn ($header) => $this->suggestField($header, $data['type']), $headers)),
        ];
        session(['import_preview' => $preview]);

        return view('settings.import-export.index', compact('preview'));
    }

    public function import(Request $request)
    {
        $preview = session('import_preview');
        abort_unless($preview, 422, 'Bitte lade zuerst eine CSV-Datei hoch.');
        $mapping = array_filter($request->input('mapping', []));
        $rows = $this->mappedRows($preview, $mapping);
        $errors = $this->validateRows($preview['type'], $rows);

        if ($errors !== []) {
            return view('settings.import-export.index', compact('preview', 'mapping', 'errors'));
        }

        if (! $request->boolean('confirm')) {
            return view('settings.import-export.index', compact('preview', 'mapping'))->with('validated', true);
        }

        $result = DB::connection('tenant')->transaction(function () use ($preview, $rows) {
            return match ($preview['type']) {
                'customers' => $this->importCustomers($rows),
                'products' => $this->importProducts($rows),
                'orders' => $this->importOrders($rows),
            };
        });
        session()->forget('import_preview');

        return redirect()->route('import-export.index')->with('success', "Import abgeschlossen: {$result['created']} erstellt, {$result['updated']} aktualisiert.");
    }

    public function export(string $type)
    {
        abort_unless(in_array($type, ['customers', 'products', 'orders', 'invoices'], true), 404);
        $rows = match ($type) {
            'customers' => Customer::on('tenant')->orderBy('id')->get()->map(fn ($item) => [$item->external_id, $item->kundennummer, $item->name, $item->email, $item->phone, $item->company, $item->street, $item->zip, $item->city, $item->country]),
            'products' => Produkt::on('tenant')->orderBy('id')->get()->map(fn ($item) => [$item->external_id, $item->artikelnummer, $item->name, $item->beschreibung, $item->ean, $item->einzelpreis, $item->steuersatz, $item->einheit, $item->status]),
            'orders' => RechnungAuftrag::on('tenant')->with('positions.produkt')->get()->flatMap(fn ($order) => $order->positions->map(fn ($position) => [$order->external_id, $order->auftragsnummer, $order->kunde_email, $order->bezeichnung, $order->typ, $order->intervall, $order->faelligkeit_tage, $order->startdatum?->format('Y-m-d'), $position->produkt?->artikelnummer, $position->beschreibung, $position->menge, $position->einzelpreis, $position->steuersatz])),
            'invoices' => Rechnung::on('tenant')->orderByDesc('date')->get()->map(fn ($item) => [$item->rechnungsnummer, $item->datum?->format('Y-m-d'), $item->kunde_name, $item->kunde_firma, $item->kunde_email, $item->nettobetrag, $item->steuerbetrag, $item->bruttobetrag, $item->status]),
        };
        $headers = match ($type) {
            'customers' => self::FIELDS['customers'], 'products' => self::FIELDS['products'], 'orders' => array_merge(['external_id', 'auftragsnummer'], array_slice(self::FIELDS['orders'], 1)),
            'invoices' => ['rechnungsnummer', 'datum', 'kunde_name', 'kunde_firma', 'kunde_email', 'nettobetrag', 'steuerbetrag', 'bruttobetrag', 'status'],
        };

        return response()->streamDownload(function () use ($headers, $rows) {
            $output = fopen('php://output', 'w');
            fputcsv($output, $headers, ';');
            foreach ($rows as $row) fputcsv($output, $row, ';');
            fclose($output);
        }, "{$type}-" . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportDatev(ExportDatevRequest $request, DatevExtfExporter $exporter)
    {
        $invoices = Rechnung::on('tenant')
            ->whereIn('status', [Rechnung::STATUS_BESTAETIGT, Rechnung::STATUS_VERSENDET, Rechnung::STATUS_BEZAHLT, Rechnung::STATUS_UEBERFAELLIG])
            ->orderBy('date')
            ->get();
        $csv = $exporter->export($invoices, $request->validated());

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="datev-'.now()->format('Ymd-His').'.csv"',
        ]);
    }

    private function mappedRows(array $preview, array $mapping): array
    {
        return array_map(function ($row) use ($preview, $mapping) {
            $values = array_combine($preview['headers'], $row);
            $mapped = [];
            foreach ($mapping as $header => $field) $mapped[$field] = trim((string) ($values[$header] ?? ''));
            return $mapped;
        }, $preview['rows']);
    }

    private function validateRows(string $type, array $rows): array
    {
        $required = match ($type) {
            'customers' => ['external_id', 'email'], 'products' => ['external_id', 'artikelnummer', 'name', 'einzelpreis'],
            'orders' => ['external_id', 'customer_email', 'beschreibung', 'menge', 'einzelpreis'],
        };
        $errors = [];
        foreach ($rows as $index => $row) foreach ($required as $field) if (blank($row[$field] ?? null)) $errors[] = 'Zeile ' . ($index + 2) . ': Feld „' . $field . '“ fehlt.';
        return $errors;
    }

    private function importCustomers(array $rows): array
    {
        $result = ['created' => 0, 'updated' => 0];
        foreach ($rows as $row) {
            $customer = Customer::on('tenant')->where('external_id', $row['external_id'])->first();
            $attributes = array_intersect_key($row, array_flip(self::FIELDS['customers']));
            $attributes['tenant_id'] = auth()->user()->tenant_id;
            $customer ? $customer->update($attributes) : Customer::on('tenant')->create($attributes);
            $result[$customer ? 'updated' : 'created']++;
        }
        return $result;
    }

    private function importProducts(array $rows): array
    {
        $result = ['created' => 0, 'updated' => 0];
        foreach ($rows as $row) {
            $product = Produkt::on('tenant')->where('external_id', $row['external_id'])->first();
            $attributes = array_intersect_key($row, array_flip(self::FIELDS['products']));
            $attributes += ['tenant_id' => auth()->user()->tenant_id, 'steuersatz' => 19, 'einheit' => 'Stück', 'status' => 'active', 'produktart' => 'gueter', 'ertragskonto' => '8400'];
            $attributes['einheit'] = match ($attributes['einheit']) {
                'Stunde', 'Std' => 'Stunde',
                default => 'Stück',
            };
            $product ? $product->update($attributes) : Produkt::on('tenant')->create($attributes);
            $result[$product ? 'updated' : 'created']++;
        }
        return $result;
    }

    private function importOrders(array $rows): array
    {
        $result = ['created' => 0, 'updated' => 0];
        foreach (collect($rows)->groupBy('external_id') as $externalId => $positions) {
            $first = $positions->first();
            $order = RechnungAuftrag::on('tenant')->where('external_id', $externalId)->first();
            $customer = Customer::on('tenant')->where('email', $first['customer_email'])->first();
            $attributes = ['tenant_id' => auth()->user()->tenant_id, 'external_id' => $externalId, 'customer_id' => $customer?->id, 'kunde_email' => $first['customer_email'], 'kunde_name' => $customer?->name, 'kunde_firma' => $customer?->company, 'bezeichnung' => $first['bezeichnung'] ?: $externalId, 'typ' => $first['typ'] ?: 'einmalig', 'intervall' => $first['intervall'] ?: null, 'faelligkeit_tage' => $first['faelligkeit_tage'] ?: 30, 'startdatum' => $first['startdatum'] ?: now()->toDateString(), 'naechste_erstellung' => $first['startdatum'] ?: now()->toDateString(), 'aktiv' => true];
            $order ? $order->update($attributes) : $order = RechnungAuftrag::on('tenant')->create($attributes);
            $order->positions()->delete();
            foreach ($positions as $number => $row) {
                $product = filled($row['artikelnummer'] ?? null) ? Produkt::on('tenant')->where('article_number', $row['artikelnummer'])->first() : null;
                $order->positions()->create(['position' => $number + 1, 'produkt_id' => $product?->id, 'beschreibung' => $row['beschreibung'], 'menge' => $row['menge'], 'einzelpreis' => $row['einzelpreis'], 'steuersatz' => $row['steuersatz'] ?: 19, 'einheit' => 'Stk', 'rabatt' => 0]);
            }
            $result[$order->wasRecentlyCreated ? 'created' : 'updated']++;
        }
        return $result;
    }

    private function suggestField(string $header, string $type): string
    {
        $normalized = strtolower(str_replace([' ', '-', '/'], '_', $header));
        return in_array($normalized, self::FIELDS[$type], true) ? $normalized : '';
    }
}
