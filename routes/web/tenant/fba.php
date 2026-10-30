<?php

use App\Http\Controllers\Fba\AmazonAccountController;
use App\Http\Controllers\Fba\FbaInventoryController;
use App\Http\Controllers\Fba\FbaShipmentController;
use Illuminate\Support\Facades\Route;

Route::resource('amazon-accounts', AmazonAccountController::class)->parameters(['amazon-accounts' => 'amazonAccount']);
Route::post('amazon-accounts/{amazonAccount}/test-connection', [AmazonAccountController::class, 'testConnection'])->name('amazon-accounts.test-connection');
Route::patch('amazon-accounts/{amazonAccount}/toggle-active', [AmazonAccountController::class, 'toggleActive'])
    ->name('amazon-accounts.toggle-active')->middleware('role:firmenadmin,superadmin');

Route::get('fba-shipments/plans', [FbaShipmentController::class, 'listPlans'])->name('fba-shipments.plans');
Route::get('fba-shipments/plans/{planId}', [FbaShipmentController::class, 'planDetail'])->name('fba-shipments.plan-detail');
Route::resource('fba-shipments', FbaShipmentController::class)->parameters(['fba-shipments' => 'fbaShipment']);
Route::post('fba-shipments/{fbaShipment}/create-plan', [FbaShipmentController::class, 'createPlan'])->name('fba-shipments.create-plan');
Route::post('fba-shipments/{fbaShipment}/register', [FbaShipmentController::class, 'register'])->name('fba-shipments.register');
Route::post('fba-shipments/{fbaShipment}/cancel', [FbaShipmentController::class, 'cancel'])->name('fba-shipments.cancel');
Route::post('fba-shipments/{fbaShipment}/check-status', [FbaShipmentController::class, 'checkStatus'])->name('fba-shipments.check-status');
Route::post('fba-shipments/{fbaShipment}/retry', [FbaShipmentController::class, 'retry'])->name('fba-shipments.retry');
Route::post('fba-shipments/{fbaShipment}/retry-register', [FbaShipmentController::class, 'retryRegister'])->name('fba-shipments.retry-register');
Route::post('fba-shipments/{fbaShipment}/reset-draft', [FbaShipmentController::class, 'resetToDraft'])->name('fba-shipments.reset-draft');
Route::patch('fba-shipments/{fbaShipment}/update-account', [FbaShipmentController::class, 'updateAccount'])->name('fba-shipments.update-account');
Route::get('fba-shipments/{fbaShipment}/transportation-options', [FbaShipmentController::class, 'transportationOptions'])->name('fba-shipments.transportation-options');
Route::post('fba-shipments/{fbaShipment}/prepare-transportation-options', [FbaShipmentController::class, 'prepareTransportationOptions'])->name('fba-shipments.prepare-transportation-options');
Route::post('fba-shipments/{fbaShipment}/select-transportation-option', [FbaShipmentController::class, 'selectTransportationOption'])->name('fba-shipments.select-transportation-option');
Route::post('fba-shipments/import-jtl', [FbaShipmentController::class, 'importJtl'])->name('fba-shipments.import-jtl');
Route::post('fba-shipments/{fbaShipment}/cartons', [FbaShipmentController::class, 'storeCarton'])->name('fba-shipments.store-carton');
Route::delete('fba-shipments/{fbaShipment}/cartons/{carton}', [FbaShipmentController::class, 'destroyCarton'])->name('fba-shipments.destroy-carton');
Route::post('fba-shipments/{fbaShipment}/pallets', [FbaShipmentController::class, 'storePallet'])->name('fba-shipments.store-pallet');
Route::delete('fba-shipments/{fbaShipment}/pallets/{pallet}', [FbaShipmentController::class, 'destroyPallet'])->name('fba-shipments.destroy-pallet');
Route::get('fba-shipments/{fbaShipment}/labels', [FbaShipmentController::class, 'labels'])->name('fba-shipments.labels');
Route::get('fba-shipments/{fbaShipment}/labels/{filename}', [FbaShipmentController::class, 'downloadLabel'])->name('fba-shipments.download-label');
Route::put('fba-shipments/{fbaShipment}/items/{fbaShipmentItem}', [FbaShipmentController::class, 'updateItem'])->name('fba-shipments.update-item');
Route::put('fba-shipments/{fbaShipment}/items', [FbaShipmentController::class, 'bulkUpdateItems'])->name('fba-shipments.bulk-update-items');
Route::patch('fba-shipments/{fbaShipment}/shipment-name', [FbaShipmentController::class, 'updateShipmentName'])->name('fba-shipments.update-shipment-name');
Route::get('fba-shipments/{fbaShipment}/amazon-items', [FbaShipmentController::class, 'amazonItems'])->name('fba-shipments.amazon-items');
Route::get('fba-shipments/{fbaShipment}/logs', [FbaShipmentController::class, 'logs'])->name('fba-shipments.logs');

Route::get('/fba-inventory', [FbaInventoryController::class, 'index'])->name('fba-inventory.index');
Route::post('/fba-inventory/sync', [FbaInventoryController::class, 'sync'])->name('fba-inventory.sync');
Route::get('/fba-inventory/sync-progress', [FbaInventoryController::class, 'syncProgress'])->name('fba-inventory.sync-progress');
