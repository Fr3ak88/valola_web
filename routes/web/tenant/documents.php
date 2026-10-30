<?php

use App\Http\Controllers\Document\DocumentController;
use Illuminate\Support\Facades\Route;

Route::prefix('documents')->name('documents.')->group(function () {
    Route::get('/', [DocumentController::class, 'index'])->name('index');
    Route::get('/create', [DocumentController::class, 'create'])->name('create');
    Route::post('/', [DocumentController::class, 'store'])->name('store');
    Route::post('/{document}/one-time-link', [DocumentController::class, 'createShareLink'])->name('share.create');
    Route::get('/{document}/download', [DocumentController::class, 'download'])->name('download');
    Route::delete('/{document}', [DocumentController::class, 'destroy'])->name('destroy');
});
