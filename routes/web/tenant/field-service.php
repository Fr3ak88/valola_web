<?php

use App\Http\Controllers\FieldService\FieldServiceController;
use App\Http\Controllers\ServiceJobMaterialController;
use Illuminate\Support\Facades\Route;

Route::prefix('field-service')->name('field-service.')->group(function () {
    Route::get('/', [FieldServiceController::class, 'index'])->name('index');
    Route::get('/create', [FieldServiceController::class, 'create'])->name('create');
    Route::post('/', [FieldServiceController::class, 'store'])->name('store');
    Route::get('/{fieldService}', [FieldServiceController::class, 'show'])->name('show');
    Route::patch('/{fieldService}/status', [FieldServiceController::class, 'updateStatus'])->name('status.update');
    Route::post('/{fieldService}/materials', [ServiceJobMaterialController::class, 'storeFieldService'])->name('materials.store');
});
