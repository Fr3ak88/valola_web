<?php

use App\Http\Controllers\Projectplannung\ProjectController;
use Illuminate\Support\Facades\Route;

Route::prefix('projectplannung')->name('projectplannung.')->group(function () {
    Route::get('projects/{project}/images/{image}', [ProjectController::class, 'image'])->name('projects.images.show');
    Route::get('projects/{project}/files/{file}', [ProjectController::class, 'file'])->name('projects.files.show');
    Route::patch('projects/{project}/status', [ProjectController::class, 'updateStatus'])->name('projects.status.update');
    Route::post('projects/{project}/notes', [ProjectController::class, 'storeNote'])->name('projects.notes.store');
    Route::delete('projects/{project}/notes/{note}', [ProjectController::class, 'destroyNote'])->name('projects.notes.destroy');
    Route::resource('projects', ProjectController::class);
});
