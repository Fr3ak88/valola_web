<?php

use App\Http\Controllers\Maintenance\MaintenanceController;
use App\Http\Controllers\ServiceJobMaterialController;
use Illuminate\Support\Facades\Route;

Route::prefix('maintenance')->name('maintenance.')->group(function () {
    Route::get('/', [MaintenanceController::class, 'index'])->name('index');
    Route::post('/assets', [MaintenanceController::class, 'storeAsset'])->name('assets.store');
    Route::get('/create', [MaintenanceController::class, 'create'])->name('create');
    Route::post('/', [MaintenanceController::class, 'store'])->name('store');
    Route::get('/{maintenance}', [MaintenanceController::class, 'show'])->name('show');
    Route::patch('/{maintenance}/status', [MaintenanceController::class, 'updateStatus'])->name('status.update');
    Route::post('/{maintenance}/materials', [ServiceJobMaterialController::class, 'storeMaintenance'])->name('materials.store');
});
