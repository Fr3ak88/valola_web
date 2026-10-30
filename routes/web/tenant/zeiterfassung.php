<?php

use App\Http\Controllers\TimeTracking\TimeEntryController;
use Illuminate\Support\Facades\Route;

Route::prefix('zeiterfassung')->name('zeiterfassung.')->group(function () {
    Route::get('/', [TimeEntryController::class, 'index'])->name('index');
    Route::post('/', [TimeEntryController::class, 'store'])->name('store');
    Route::delete('/{timeEntry}', [TimeEntryController::class, 'destroy'])->name('destroy');
});
