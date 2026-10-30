<?php

use App\Http\Controllers\Otl\OtlController;
use App\Http\Controllers\Otl\OtlRequestController;
use App\Http\Controllers\Otl\OtlUploadController;
use App\Http\Controllers\OneTimeLink\OneTimeLinkController;
use Illuminate\Support\Facades\Route;

Route::prefix('otl')->name('otl.')->group(function () {
    Route::get('/', [OneTimeLinkController::class, 'index'])->name('index');
    Route::get('/create', [OneTimeLinkController::class, 'create'])->name('create');
    Route::post('/', [OneTimeLinkController::class, 'store'])->name('store');
    Route::post('/{oneTimeLink}/revoke', [OneTimeLinkController::class, 'revoke'])->name('revoke');
    Route::delete('/{oneTimeLink}', [OneTimeLinkController::class, 'destroy'])->name('destroy');
});

Route::prefix('otl/encrypted')->name('otl.encrypted.')->group(function () {
    Route::get('/', [OtlController::class, 'index'])->name('index');
    Route::get('/create', [OtlController::class, 'create'])->name('create');
    Route::post('/', [OtlController::class, 'store'])->name('store');
    Route::delete('/{secret}', [OtlController::class, 'destroy'])->name('destroy');
});

Route::prefix('otl/encrypted')->name('otl.encrypted.')->group(function () {
    Route::get('/uploads/{secret}', [OtlUploadController::class, 'show'])->name('uploads.show');
    Route::post('/uploads/{secret}/files/{file}/targets', [OtlUploadController::class, 'targets'])->name('uploads.targets');
    Route::post('/uploads/{secret}/files/{file}/complete', [OtlUploadController::class, 'complete'])->name('uploads.complete');
    Route::post('/uploads/{secret}/finalize', [OtlUploadController::class, 'finalize'])->name('uploads.finalize');

    Route::get('/requests/create', [OtlRequestController::class, 'create'])->name('requests.create');
    Route::post('/requests', [OtlRequestController::class, 'store'])->name('requests.store');
    Route::get('/requests/{secret}', [OtlRequestController::class, 'show'])->name('requests.show');
    Route::post('/requests/{secret}/payload', [OtlRequestController::class, 'payload'])->name('requests.payload');
    Route::post('/requests/{secret}/files/{file}/targets', [OtlRequestController::class, 'targets'])->name('requests.targets');
    Route::post('/requests/{secret}/consume', [OtlRequestController::class, 'consume'])->name('requests.consume');
});
