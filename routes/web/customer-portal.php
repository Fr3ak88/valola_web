<?php

use App\Http\Controllers\Customer\Auth\InviteController;
use App\Http\Controllers\Customer\Auth\LoginController;
use App\Http\Controllers\Customer\Auth\RegisterController;
use App\Http\Controllers\Customer\InvoiceController;
use App\Http\Controllers\Customer\InvoicePaymentController;
use App\Http\Controllers\Customer\AngebotController;
use App\Http\Controllers\PublicAngebotController;
use Illuminate\Support\Facades\Route;

Route::prefix('customer')->name('customer.')->group(function () {
    Route::get('/einladung/{token}', [InviteController::class, 'show'])->name('invite.show');
    Route::post('/einladung/{token}', [InviteController::class, 'accept'])->name('invite.accept');
    Route::get('/angebot/{token}', [PublicAngebotController::class, 'show'])->middleware('throttle:30,1')->name('offers.public.show');
    Route::get('/angebot/{token}/annahme-anfordern', [PublicAngebotController::class, 'requestAcceptanceFromEmail'])->middleware('throttle:5,1')->name('offers.public.accept-email');
    Route::post('/angebot/{token}/annahme', [PublicAngebotController::class, 'requestAcceptance'])->middleware('throttle:5,1')->name('offers.public.accept');
    Route::get('/angebot/annahme/{token}', [PublicAngebotController::class, 'confirm'])->middleware('throttle:10,1')->name('offers.public.confirm');
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
    Route::post('/logout', function () {
        auth('customer')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('customer.login');
    })->name('logout');

    Route::middleware('auth:customer')->group(function () {
        Route::get('/dashboard', App\Http\Controllers\Customer\DashboardController::class)->name('dashboard');
        Route::get('/profile', [App\Http\Controllers\Customer\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [App\Http\Controllers\Customer\ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [App\Http\Controllers\Customer\ProfileController::class, 'updatePassword'])->name('profile.password');
        Route::get('/support', [App\Http\Controllers\Customer\SupportController::class, 'index'])->name('support.index');
        Route::get('/support/neu', [App\Http\Controllers\Customer\SupportController::class, 'create'])->name('support.create');
        Route::post('/support', [App\Http\Controllers\Customer\SupportController::class, 'store'])->name('support.store');
        Route::get('/knowledge-base', [App\Http\Controllers\Customer\KnowledgeBaseController::class, 'index'])->name('knowledge-base.index');
        Route::get('/knowledge-base/suggestions', [App\Http\Controllers\Customer\KnowledgeBaseController::class, 'suggestions'])->middleware('throttle:30,1')->name('knowledge-base.suggestions');
        Route::get('/knowledge-base/{slug}', [App\Http\Controllers\Customer\KnowledgeBaseController::class, 'show'])->name('knowledge-base.show');
        Route::get('/support/{ticketId}', [App\Http\Controllers\Customer\SupportController::class, 'show'])->name('support.show');
        Route::post('/support/{ticketId}/reply', [App\Http\Controllers\Customer\SupportController::class, 'reply'])->name('support.reply');
        Route::get('/rechnungen', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/rechnungen/{rechnung}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/rechnungen/{rechnung}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
        Route::post('/rechnungen/{rechnung}/zahlung', [InvoicePaymentController::class, 'checkout'])->name('invoices.payment.checkout');
        Route::get('/angebote', [AngebotController::class, 'index'])->name('offers.index');
        Route::get('/angebote/{angebot}', [AngebotController::class, 'show'])->name('offers.show');
        Route::post('/angebote/{angebot}/annahme', [AngebotController::class, 'requestAcceptance'])->name('offers.accept');
        Route::post('/angebote/{angebot}/ablehnen', [AngebotController::class, 'decline'])->name('offers.decline');
        Route::get('/angebote/{angebot}/pdf', [AngebotController::class, 'pdf'])->name('offers.pdf');
    });
});
