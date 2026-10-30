<?php

use App\Http\Controllers\Administration\FirmenadminController;
use App\Http\Controllers\KnowledgeBase\KnowledgeBaseController;
use App\Http\Controllers\Support\SupportController;
use Illuminate\Support\Facades\Route;

Route::get('/support', [SupportController::class, 'index'])->name('support.index');
Route::get('/support/neu', [SupportController::class, 'create'])->name('support.create');
Route::post('/support', [SupportController::class, 'store'])->name('support.store');
Route::get('/support/{ticketId}/attachments/{messageId}/{attachment}', [SupportController::class, 'attachment'])->whereNumber(['ticketId', 'messageId', 'attachment'])->name('support.attachment');
Route::get('/support/{ticketId}', [SupportController::class, 'show'])->name('support.show');
Route::post('/support/{ticketId}/reply', [SupportController::class, 'reply'])->name('support.reply');
Route::put('/support/{ticketId}/status', [SupportController::class, 'updateStatus'])->name('support.update-status');
Route::delete('/support/{ticketId}', [SupportController::class, 'destroy'])->name('support.destroy');
Route::get('/knowledge-base', [KnowledgeBaseController::class, 'index'])->name('knowledge-base.index');
Route::get('/knowledge-base/create', [KnowledgeBaseController::class, 'create'])->name('knowledge-base.create');
Route::post('/knowledge-base', [KnowledgeBaseController::class, 'store'])->name('knowledge-base.store');
Route::get('/knowledge-base/{article}', [KnowledgeBaseController::class, 'show'])->name('knowledge-base.show');
Route::get('/knowledge-base/{article}/edit', [KnowledgeBaseController::class, 'edit'])->name('knowledge-base.edit');
Route::put('/knowledge-base/{article}', [KnowledgeBaseController::class, 'update'])->name('knowledge-base.update');
Route::delete('/knowledge-base/{article}', [KnowledgeBaseController::class, 'destroy'])->name('knowledge-base.destroy');
Route::prefix('team')->name('firmenadmin.')->middleware('role:firmenadmin,superadmin')->group(function () {
    Route::get('/', [FirmenadminController::class, 'index'])->name('users.index');
    Route::get('/modules', [FirmenadminController::class, 'editModules'])->name('modules.edit');
    Route::put('/modules', [FirmenadminController::class, 'updateModules'])->name('modules.update');
    Route::get('/neu', [FirmenadminController::class, 'create'])->name('users.create');
    Route::post('/', [FirmenadminController::class, 'store'])->name('users.store');
    Route::get('/{user}/bearbeiten', [FirmenadminController::class, 'edit'])->name('users.edit');
    Route::put('/{user}', [FirmenadminController::class, 'update'])->name('users.update');
    Route::delete('/{user}', [FirmenadminController::class, 'destroy'])->name('users.destroy');
});
