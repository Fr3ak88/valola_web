<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Billing\Rechnung;
use App\Models\Billing\Angebot;
use App\Models\Support\SupportTicket;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $customer = auth('customer')->user();

        $openTickets = $customer->supportTickets()->where('status', 'open')->count();
        $inProgressTickets = $customer->supportTickets()->where('status', 'in_progress')->count();
        $closedTickets = $customer->supportTickets()->where('status', 'closed')->count();

        $recentTickets = $customer->supportTickets()->latest()->take(5)->get();
        $recentInvoices = Rechnung::withoutGlobalScope('tenant')
            ->where(function ($query) use ($customer) {
                $query->where('customer_id', $customer->id)
                    ->orWhere(function ($query) use ($customer) {
                        $query->whereNull('customer_id')
                            ->where('tenant_id', $customer->tenant_id)
                            ->whereRaw('LOWER(customer_email) = ?', [mb_strtolower($customer->email)]);
                    });
            })
            ->where('status', '!=', Rechnung::STATUS_DRAFT)
            ->orderByDesc('datum')
            ->take(5)
            ->get();

        $recentOffers = Angebot::where('customer_id', $customer->id)
            ->where('status', '!=', Angebot::STATUS_ENTWURF)
            ->latest()
            ->take(5)
            ->get();

        return view('customer.dashboard', compact('customer', 'openTickets', 'inProgressTickets', 'closedTickets', 'recentTickets', 'recentInvoices', 'recentOffers'));
    }
}
