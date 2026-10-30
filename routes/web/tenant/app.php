<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\PasskeyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Identity\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', DashboardController::class)->name('dashboard');
Route::post('/dashboard/widgets', [DashboardController::class, 'saveWidgets'])->name('dashboard.widgets');
Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::put('/profile/tenant', [ProfileController::class, 'updateTenant'])->name('profile.update-tenant');
Route::delete('/profile/passkeys/{passkey}', [PasskeyController::class, 'destroy'])->name('profile.passkeys.destroy');
