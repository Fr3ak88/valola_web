<?php

use App\Http\Controllers\Billing\BuchhaltungSettingsController;
use App\Http\Controllers\Email\EmailClientController;
use App\Http\Controllers\Email\EmailClientOAuthController;
use App\Http\Controllers\Email\EmailClientSettingsController;
use App\Http\Controllers\Email\EmailSettingsController;
use App\Http\Controllers\Email\EmailStorageAddOnController;
use App\Http\Controllers\Email\SupportEmailSettingsController;
use Illuminate\Support\Facades\Route;

Route::get('email', [EmailClientController::class, 'index'])->name('email.index');
Route::post('email/sync', [EmailClientController::class, 'sync'])->name('email.sync');
Route::get('email/messages/{message}', [EmailClientController::class, 'show'])->name('email.messages.show');
Route::delete('email/messages/{message}', [EmailClientController::class, 'destroy'])->name('email.messages.destroy');
Route::post('email/messages/{message}/send', [EmailClientController::class, 'send'])->name('email.messages.send');
Route::post('email/storage/checkout', [EmailStorageAddOnController::class, 'checkout'])->name('email-storage.checkout');
Route::get('email/storage/{addOn}/callback', [EmailStorageAddOnController::class, 'callback'])->name('email-storage.callback');
Route::get('/settings/email', [EmailSettingsController::class, 'edit'])->name('email-settings.edit');
Route::put('/settings/email', [EmailSettingsController::class, 'update'])->name('email-settings.update');
Route::post('/settings/email/test', [EmailSettingsController::class, 'test'])->name('email-settings.test');
Route::get('/settings/email-client', [EmailClientSettingsController::class, 'edit'])->name('email-client-settings.edit');
Route::post('/settings/email-client', [EmailClientSettingsController::class, 'store'])->name('email-client-settings.store');
Route::put('/settings/email-client/{account}', [EmailClientSettingsController::class, 'update'])->name('email-client-settings.update');
Route::post('/settings/email-client/test', [EmailClientSettingsController::class, 'test'])->name('email-client-settings.test');
Route::delete('/settings/email-client/{account}', [EmailClientSettingsController::class, 'destroy'])->name('email-client-settings.destroy');
Route::get('/settings/email-client/oauth/{provider}', [EmailClientOAuthController::class, 'redirect'])->name('email-client.oauth.redirect');
Route::delete('/settings/email-client/oauth/{account}', [EmailClientOAuthController::class, 'disconnect'])->name('email-client.oauth.disconnect');
Route::get('/settings/support-email', [SupportEmailSettingsController::class, 'edit'])->name('support-email-settings.edit');
Route::put('/settings/support-email', [SupportEmailSettingsController::class, 'update'])->name('support-email-settings.update');
Route::post('/settings/support-email/test-imap', [SupportEmailSettingsController::class, 'testImap'])->name('support-email-settings.test-imap');
Route::post('/settings/support-email/fetch-from-date', [SupportEmailSettingsController::class, 'fetchFromDate'])->name('support-email-settings.fetch-from-date');
Route::post('/settings/support-email/test-smtp', [SupportEmailSettingsController::class, 'testSmtp'])->name('support-email-settings.test-smtp');
Route::get('/settings/buchhaltung', [BuchhaltungSettingsController::class, 'edit'])->name('buchhaltung-settings.edit');
Route::put('/settings/buchhaltung', [BuchhaltungSettingsController::class, 'update'])->name('buchhaltung-settings.update');
