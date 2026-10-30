<?php

declare(strict_types=1);

use App\Http\Controllers\Auth;
use App\Http\Controllers\Auth\PasskeyController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Compliance\AvvController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [Auth\LoginController::class, 'show'])->name('login');
Route::post('/login', [Auth\LoginController::class, 'store']);
Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'store'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
Route::get('/register', [Auth\RegisterController::class, 'show'])->name('register');
Route::get('/register/form', [Auth\RegisterController::class, 'form'])->name('register.form');
Route::post('/register', [Auth\RegisterController::class, 'store'])->middleware('throttle:5,1');
Route::post('/logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('home');
})->name('logout');

Route::middleware(['auth', 'tenant'])->group(function () {
    Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/two-factor/setup', [TwoFactorController::class, 'confirmSetup'])->name('two-factor.setup.confirm');
    Route::get('/two-factor/recovery-codes', [TwoFactorController::class, 'recoveryCodes'])->name('two-factor.recovery-codes');
    Route::post('/two-factor/recovery-codes', [TwoFactorController::class, 'acknowledgeRecoveryCodes'])->name('two-factor.recovery-codes.acknowledge');
    Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'verifyChallenge'])->name('two-factor.challenge.verify');
    Route::get('/two-factor/passkey/options', [PasskeyController::class, 'verificationOptions'])->name('two-factor.passkey.options');
    Route::post('/two-factor/passkey', [PasskeyController::class, 'verify'])->name('two-factor.passkey.verify');
    Route::get('/two-factor/passkey/register/options', [PasskeyController::class, 'registrationOptions'])->name('two-factor.passkey.register.options');
    Route::post('/two-factor/passkey/register', [PasskeyController::class, 'store'])->name('two-factor.passkey.register.store');
    Route::get('/avv', [AvvController::class, 'show'])->name('avv.show');
    Route::post('/avv', [AvvController::class, 'accept'])->name('avv.accept');
});
