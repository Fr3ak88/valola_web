<?php

namespace App\Http\Controllers;

use App\Models\Crm\Customer;
use App\Models\Catalog\Produkt;
use App\Models\Billing\Rechnung;
use App\Models\Billing\RechnungAuftrag;
use App\Models\Billing\Angebot;
use App\Models\FieldService\FieldServiceJob;
use App\Models\Support\SupportTicket;
use App\Models\Projectplannung\Project;
use App\Models\Maintenance\MaintenanceRequest;
use App\Models\TimeTracking\TimeEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const ALL_WIDGETS = [
        'support_tickets'   => ['module' => 'support',   'label' => 'widgets.support_tickets', 'icon' => 'headphones'],
        'recent_users'      => ['module' => null,        'label' => 'widgets.recent_users',    'icon' => 'activity',   'admin_only' => true],
        'kunden'            => ['module' => 'customers', 'label' => 'widgets.customers',       'icon' => 'users'],
        'produkte'          => ['module' => 'products',  'label' => 'widgets.products',        'icon' => 'tag'],
        'auftraege'         => ['module' => 'invoices',  'label' => 'widgets.orders',          'icon' => 'repeat'],
        'rechnungen'        => ['module' => 'invoices',  'label' => 'widgets.invoices',        'icon' => 'file-text'],
        'projects'          => ['module' => 'projectplannung', 'label' => 'widgets.projects', 'icon' => 'folder-kanban'],
        'time_tracking'     => ['module' => 'time_tracking', 'label' => 'widgets.time_tracking', 'icon' => 'clock-3'],
        'maintenance'       => ['module' => 'maintenance', 'label' => 'widgets.maintenance', 'icon' => 'wrench'],
        'field_service'     => ['module' => 'field_service', 'label' => 'widgets.field_service', 'icon' => 'briefcase-business'],
        'offers'            => ['module' => 'offers', 'label' => 'widgets.offers', 'icon' => 'file-check-2'],
    ];

    private const DEFAULT_WIDGETS_ADMIN = [
        'support_tickets', 'kunden', 'produkte',
        'auftraege', 'rechnungen', 'offers', 'projects', 'time_tracking', 'maintenance', 'field_service', 'recent_users',
    ];

    private const DEFAULT_WIDGETS_USER = [
        'support_tickets', 'kunden', 'produkte',
        'auftraege', 'rechnungen', 'offers', 'projects', 'time_tracking', 'maintenance', 'field_service',
    ];

    public function __invoke()
    {
        $user = auth()->user();
        $tenant = $user->tenant;
        $modules = $user->enabledModules();

        $availableWidgets = $this->getAvailableWidgets($modules, $user);
        $activeWidgets = $this->getActiveWidgets($user, $availableWidgets);

        $widgetData = $this->loadWidgetData($activeWidgets, $tenant->id, $user);

        return view('dashboard', compact(
            'modules',
            'availableWidgets',
            'activeWidgets',
            'widgetData',
        ));
    }

    public function saveWidgets(Request $request)
    {
        $user = auth()->user();
        $modules = $user->enabledModules();
        $available = $this->getAvailableWidgets($modules, $user);

        $validated = $request->validate([
            'widgets'   => 'required|array',
            'widgets.*' => 'string|in:' . implode(',', array_keys($available)),
        ]);

        $user->dashboard_widgets = $validated['widgets'];
        $user->save();

        return response()->json(['success' => true]);
    }

    private function getAvailableWidgets(array $modules, User $user): array
    {
        $result = [];

        foreach (self::ALL_WIDGETS as $key => $config) {
            if ($config['module'] !== null && !in_array($config['module'], $modules)) {
                continue;
            }
            if (($config['admin_only'] ?? false) && !$user->isFirmenadmin()) {
                continue;
            }
            $config['label'] = __('dashboard.' . $config['label']);
            $result[$key] = $config;
        }

        return $result;
    }

    private function getActiveWidgets(User $user, array $available): array
    {
        $stored = $user->dashboard_widgets;

        if (is_array($stored) && count($stored) > 0) {
            return array_values(array_intersect($stored, array_keys($available)));
        }

        return $user->isFirmenadmin()
            ? array_values(array_intersect(self::DEFAULT_WIDGETS_ADMIN, array_keys($available)))
            : array_values(array_intersect(self::DEFAULT_WIDGETS_USER, array_keys($available)));
    }

    private function loadWidgetData(array $activeWidgets, int $tenantId, User $user): array
    {
        $data = [];

        foreach ($activeWidgets as $widget) {
            $data[$widget] = match ($widget) {
                'support_tickets' => [
                    'total'       => SupportTicket::where('tenant_id', $tenantId)->count(),
                    'open'        => SupportTicket::where('tenant_id', $tenantId)->where('status', 'open')->count(),
                    'in_progress' => SupportTicket::where('tenant_id', $tenantId)->where('status', 'in_progress')->count(),
                    'closed'      => SupportTicket::where('tenant_id', $tenantId)->where('status', 'closed')->count(),
                ],
                'recent_users' => User::where('tenant_id', $tenantId)
                    ->whereNotNull('last_seen_at')
                    ->orderByDesc('last_seen_at')
                    ->take(10)
                    ->get(),
                'kunden' => [
                    'total' => Customer::where('tenant_id', $tenantId)->count(),
                ],
                'produkte' => [
                    'total' => Produkt::where('tenant_id', $tenantId)->count(),
                ],
                'rechnungen' => [
                    'total'       => Rechnung::where('tenant_id', $tenantId)->count(),
                    'draft'       => Rechnung::where('tenant_id', $tenantId)->where('status', 'draft')->count(),
                    'versendet'   => Rechnung::where('tenant_id', $tenantId)->where('status', 'versendet')->count(),
                    'bezahlt'     => Rechnung::where('tenant_id', $tenantId)->where('status', 'bezahlt')->count(),
                    'ueberfaellig'=> Rechnung::where('tenant_id', $tenantId)->where('status', 'ueberfaellig')->count(),
                ],
                'auftraege' => [
                    'total'  => RechnungAuftrag::where('tenant_id', $tenantId)->count(),
                    'aktiv'  => RechnungAuftrag::where('tenant_id', $tenantId)->where('active', true)->count(),
                    'pausiert' => RechnungAuftrag::where('tenant_id', $tenantId)->where('active', false)->count(),
                    'ohne_rechnung' => RechnungAuftrag::where('tenant_id', $tenantId)
                        ->whereDoesntHave('rechnungen')
                        ->count(),
                ],
                'projects' => [
                    'total' => Project::on('tenant')->where('tenant_id', $tenantId)->count(),
                    'planned' => Project::on('tenant')->where('tenant_id', $tenantId)->where('status', 'planned')->count(),
                    'active' => Project::on('tenant')->where('tenant_id', $tenantId)->where('status', 'active')->count(),
                    'high_priority' => Project::on('tenant')->where('tenant_id', $tenantId)->where('priority', 'high')->count(),
                ],
                'time_tracking' => [
                    'entries' => TimeEntry::on('tenant')->where('tenant_id', $tenantId)->count(),
                    'today_minutes' => TimeEntry::on('tenant')->where('tenant_id', $tenantId)->whereDate('entry_date', today())->sum('minutes'),
                    'month_minutes' => TimeEntry::on('tenant')->where('tenant_id', $tenantId)->whereBetween('entry_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('minutes'),
                ],
                'maintenance' => [
                    'open' => MaintenanceRequest::on('tenant')->where('tenant_id', $tenantId)->where('status', 'planned')->count(),
                    'in_progress' => MaintenanceRequest::on('tenant')->where('tenant_id', $tenantId)->where('status', 'in_progress')->count(),
                    'overdue' => MaintenanceRequest::on('tenant')->whereNotIn('status', ['done', 'cancelled'])->whereDate('scheduled_for', '<', today())->count(),
                ],
                'field_service' => [
                    'planned' => FieldServiceJob::on('tenant')->where('tenant_id', $tenantId)->where('status', 'planned')->count(),
                    'on_site' => FieldServiceJob::on('tenant')->where('tenant_id', $tenantId)->where('status', 'on_site')->count(),
                    'today' => FieldServiceJob::on('tenant')->whereNotIn('status', ['done', 'cancelled'])->whereDate('scheduled_for', today())->count(),
                ],
                'offers' => [
                    'draft' => Angebot::on('tenant')->where('tenant_id', $tenantId)->where('status', Angebot::STATUS_ENTWURF)->count(),
                    'sent' => Angebot::on('tenant')->where('tenant_id', $tenantId)->where('status', Angebot::STATUS_VERSENDET)->count(),
                    'pending' => Angebot::on('tenant')->where('tenant_id', $tenantId)->where('status', Angebot::STATUS_ANNAHME_AUSSTEHEND)->count(),
                ],
                default => null,
            };
        }

        return $data;
    }
}
