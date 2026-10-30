<?php

namespace App\Http\Controllers\Supply;

use App\Http\Controllers\Controller;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class SupplyPurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'sort' => 'nullable:in:created,order_number,status,delivery_date',
            'direction' => 'nullable:in:asc,desc',
            'period' => 'nullable:in:last_30_days,today,date,month,year',
            'filter_date' => 'nullable|date_format:Y-m-d',
            'filter_month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'filter_year' => 'nullable|integer|min:2000|max:2100',
        ]);

        $sortColumns = [
            'created' => 'a.dErstellt',
            'order_number' => 'a.cEigeneBestellnummer',
            'status' => 'a.nStatus',
            'delivery_date' => 'a.dLieferdatum',
        ];
        $sort = $filters['sort'] ?? 'created';
        $direction = $filters['direction'] ?? 'desc';
        $period = $filters['period'] ?? 'last_30_days';
        $filterDate = $filters['filter_date'] ?? now()->format('Y-m-d');
        $filterMonth = $filters['filter_month'] ?? now()->format('Y-m');
        $filterYear = (int) ($filters['filter_year'] ?? now()->year);
        [$where, $bindings] = match ($period) {
            'today' => [' WHERE CONVERT(date, a.dErstellt) = ?', [now()->toDateString()]],
            'date' => [' WHERE CONVERT(date, a.dErstellt) = ?', [$filterDate]],
            'month' => [' WHERE YEAR(a.dErstellt) = ? AND MONTH(a.dErstellt) = ?', [(int) substr($filterMonth, 0, 4), (int) substr($filterMonth, 5, 2)]],
            'year' => [' WHERE YEAR(a.dErstellt) = ?', [$filterYear]],
            default => [' WHERE CONVERT(date, a.dErstellt) BETWEEN ? AND ?', [now()->subDays(30)->toDateString(), now()->toDateString()]],
        };

        try {
            $connection = $this->jtlConnection($request);
            $availableYears = collect($connection->select('
                SELECT DISTINCT YEAR(dErstellt) AS year
                FROM dbo.tLieferantenBestellung
                WHERE dErstellt IS NOT NULL
                ORDER BY year DESC
            '))->pluck('year')->map(fn ($year) => (int) $year)->all();
            $purchaseOrders = collect($connection->select(
                'SELECT
                    a.kLieferantenBestellung AS id,
                    a.dErstellt AS created_at,
                    a.cEigeneBestellnummer AS order_number,
                    a.cFremdbelegnummer AS external_reference,
                    b.cFirma AS supplier_name,
                    CASE a.nStatus
                        WHEN 500 THEN \'Abgeschlossen\'
                        WHEN 0 THEN \'Offen\'
                        WHEN 5 THEN \'Freigegeben\'
                        WHEN 20 THEN \'In Bearbeitung\'
                        WHEN 30 THEN \'Teilgeliefert\'
                        ELSE \'Unbekannt\'
                    END AS status,
                    c.cName AS warehouse_name,
                    a.dLieferdatum AS delivery_date,
                    a.nBestaetigt AS confirmed,
                    a.cInternerKommentar AS comment
                FROM dbo.tLieferantenBestellung AS a
                JOIN dbo.tLieferant AS b ON a.kLieferant = b.kLieferant
                JOIN dbo.tWarenLager AS c ON a.kLager = c.kWarenLager'
                . $where
                . ' ORDER BY ' . $sortColumns[$sort] . ' ' . $direction,
                $bindings,
            ));
        } catch (\Throwable $exception) {
            return back()->with('error', 'Lieferantenbestellungen konnten nicht aus der JTL-Wawi geladen werden: ' . $exception->getMessage());
        }

        return view('supply.purchase-orders.index', compact(
            'purchaseOrders',
            'sort',
            'direction',
            'period',
            'filterDate',
            'filterMonth',
            'filterYear',
            'availableYears',
        ));
    }

    public function toggleConfirmation(Request $request, int $purchaseOrder): RedirectResponse
    {
        try {
            $connection = $this->jtlConnection($request);
            $order = $connection->selectOne(
                'SELECT nBestaetigt FROM dbo.tLieferantenBestellung WHERE kLieferantenBestellung = ?',
                [$purchaseOrder],
            );

            if (! $order) {
                return back()->with('error', 'Lieferantenbestellung wurde nicht gefunden.');
            }

            $connection->update(
                'UPDATE dbo.tLieferantenBestellung SET nBestaetigt = ? WHERE kLieferantenBestellung = ?',
                [(int) ! $order->nBestaetigt, $purchaseOrder],
            );
        } catch (\Throwable $exception) {
            return back()->with('error', 'Bestätigung konnte nicht geändert werden: ' . $exception->getMessage());
        }

        return back()->with('success', 'Bestätigung wurde aktualisiert.');
    }

    public function updateDeliveryDate(Request $request, int $purchaseOrder): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_date' => 'nullable|date_format:Y-m-d',
        ]);

        try {
            $connection = $this->jtlConnection($request);
            $updated = $connection->update(
                'UPDATE dbo.tLieferantenBestellung SET dLieferdatum = ? WHERE kLieferantenBestellung = ?',
                [$validated['delivery_date'] ?? null, $purchaseOrder],
            );

            if ($updated === 0) {
                return back()->with('error', 'Lieferantenbestellung wurde nicht gefunden.');
            }
        } catch (\Throwable $exception) {
            return back()->with('error', 'Lieferdatum konnte nicht geändert werden: ' . $exception->getMessage());
        }

        return back()->with('success', 'Lieferdatum wurde in der JTL-Wawi aktualisiert.');
    }

    private function jtlConnection(Request $request)
    {
        $tenant = $request->user()->tenant;

        if (! $tenant->jtl_host || ! $tenant->jtl_password) {
            throw new \RuntimeException('JTL-Wawi Datenbank-Verbindung ist nicht eingerichtet.');
        }

        config([
            'database.connections.jtl.driver' => 'sqlsrv',
            'database.connections.jtl.host' => $tenant->jtl_host,
            'database.connections.jtl.port' => $tenant->jtl_port,
            'database.connections.jtl.database' => $tenant->jtl_database,
            'database.connections.jtl.username' => $tenant->jtl_username,
            'database.connections.jtl.password' => Crypt::decryptString($tenant->jtl_password),
            'database.connections.jtl.encrypt' => 'no',
            'database.connections.jtl.trust_server_certificate' => 'true',
        ]);

        DB::purge('jtl');

        return DB::connection('jtl');
    }
}
