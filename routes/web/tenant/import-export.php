<?php

use App\Http\Controllers\ImportExport\ImportExportController;
use Illuminate\Support\Facades\Route;

Route::prefix('settings/import-export')->name('import-export.')->group(function () {
    Route::get('/', [ImportExportController::class, 'index'])->name('index');
    Route::post('preview', [ImportExportController::class, 'preview'])->name('preview');
    Route::post('import', [ImportExportController::class, 'import'])->name('import');
    Route::post('export/datev', [ImportExportController::class, 'exportDatev'])->name('export.datev');
    Route::get('export/{type}', [ImportExportController::class, 'export'])->name('export');
});
