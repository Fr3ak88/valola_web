<?php

use App\Http\Controllers\OneTimeLink\OneTimeLinkController;
use Illuminate\Support\Facades\Route;

Route::prefix('otl')->name('otl.')->group(function () {
    Route::get('/', [OneTimeLinkController::class, 'index'])->name('index');
    Route::get('/create', [OneTimeLinkController::class, 'create'])->name('create');
    Route::post('/', [OneTimeLinkController::class, 'store'])->name('store');
    Route::post('/{oneTimeLink}/revoke', [OneTimeLinkController::class, 'revoke'])->name('revoke');
    Route::delete('/{oneTimeLink}', [OneTimeLinkController::class, 'destroy'])->name('destroy');
});
