<?php

namespace App\Http\Controllers\Storlogix;

use App\Http\Controllers\Controller;
use App\Models\Storlogix\Order;
use App\Models\Storlogix\Product;
use App\Models\Storlogix\ReturnRecord;
use App\Models\Storlogix\Shipment;
use App\Models\Storlogix\SyncLog;

class StorlogixDashboardController extends Controller
{
    public function __invoke()
    {
        $today = now()->startOfDay();

        $stats = [
            'products'      => Product::count(),
            'orders_today'  => Order::where('ordered_at', '>=', $today)->count(),
            'orders_total'  => Order::count(),
            'open_orders'   => Order::whereIn('status', ['new', 'processing'])->count(),
            'shipments_pending' => Shipment::where('status', 'pending')->count(),
            'shipments_today'   => Shipment::where('shipped_at', '>=', $today)->count(),
            'returns'       => ReturnRecord::count(),
            'returns_open'  => ReturnRecord::where('status', 'received')->count(),
        ];

        $recentOrders = Order::latest('ordered_at')
            ->take(10)
            ->get();

        $recentShipments = Shipment::with('order')
            ->latest()
            ->take(10)
            ->get();

        $recentReturns = ReturnRecord::latest('received_at')
            ->take(10)
            ->get();

        $recentLogs = SyncLog::latest()
            ->take(20)
            ->get();

        return view('storlogix.dashboard', compact(
            'stats', 'recentOrders', 'recentShipments', 'recentReturns', 'recentLogs'
        ));
    }
}
