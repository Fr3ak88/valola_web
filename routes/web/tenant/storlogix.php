<?php

use App\Http\Controllers\Storlogix\StorlogixDashboardController;
use App\Http\Controllers\Storlogix\StorlogixOrderController;
use App\Http\Controllers\Storlogix\StorlogixProductController;
use App\Http\Controllers\Storlogix\StorlogixReturnController;
use App\Http\Controllers\Storlogix\StorlogixShipmentController;
use App\Http\Controllers\Storlogix\StorlogixSyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('storlogix')->name('storlogix.')->group(function () {
    Route::get('/', StorlogixDashboardController::class)->name('dashboard');
    Route::get('bestaende', [StorlogixProductController::class, 'index'])->name('products.index');
    Route::resource('orders', StorlogixOrderController::class)->except(['create', 'store'])->parameters(['orders' => 'order']);
    Route::resource('shipments', StorlogixShipmentController::class)->except(['create', 'store'])->parameters(['shipments' => 'shipment']);
    Route::get('returns', [StorlogixReturnController::class, 'index'])->name('returns.index');
    Route::get('returns/{return}', [StorlogixReturnController::class, 'show'])->name('returns.show');
    Route::put('returns/{return}', [StorlogixReturnController::class, 'update'])->name('returns.update');
    Route::get('sync', [StorlogixSyncController::class, 'index'])->name('sync.index');
    Route::post('sync/items', [StorlogixSyncController::class, 'syncItems'])->name('sync.items');
    Route::post('sync/stocks', [StorlogixSyncController::class, 'syncStocks'])->name('sync.stocks');
    Route::post('sync/orders', [StorlogixSyncController::class, 'syncOrders'])->name('sync.orders');
    Route::post('sync/stocks/push', [StorlogixSyncController::class, 'pushStocks'])->name('sync.stocks.push');
    Route::post('sync/storlogix/returns', [StorlogixSyncController::class, 'syncStorlogixReturns'])->name('sync.storlogix.returns');
    Route::post('sync/storlogix/stock', [StorlogixSyncController::class, 'syncStorlogixStock'])->name('sync.storlogix.stock');
    Route::post('sync/storlogix/articles', [StorlogixSyncController::class, 'syncArticlesToStorlogix'])->name('sync.storlogix.articles');
    Route::post('sync/storlogix/goods-receipts', [StorlogixSyncController::class, 'syncGoodsReceipts'])->name('sync.storlogix.goods-receipts');
    Route::post('sync/storlogix/stock-changes', [StorlogixSyncController::class, 'syncStockChanges'])->name('sync.storlogix.stock-changes');
    Route::post('sync/storlogix/order-updates', [StorlogixSyncController::class, 'syncOrderUpdates'])->name('sync.storlogix.order-updates');
    Route::post('orders/{order}/send-storlogix', [StorlogixSyncController::class, 'sendDeliveryOrder'])->name('orders.send-storlogix');
});
