<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::get('/', [Admin\AdminController::class, 'dashboard'])->name('dashboard');
Route::get('/system', [Admin\AdminController::class, 'system'])->name('system');
Route::get('/cronjobs', [Admin\CronJobController::class, 'index'])->name('cron-jobs.index');
Route::put('/cronjobs', [Admin\CronJobController::class, 'update'])->name('cron-jobs.update');
Route::get('/system/email-oauth', [Admin\EmailOAuthProviderController::class, 'edit'])->name('system.email-oauth.edit');
Route::put('/system/email-oauth', [Admin\EmailOAuthProviderController::class, 'update'])->name('system.email-oauth.update');
Route::get('/backups', [Admin\BackupController::class, 'index'])->name('backups.index');
Route::post('/backups/system', [Admin\BackupController::class, 'system'])->name('backups.system');
Route::post('/backups/code', [Admin\BackupController::class, 'code'])->name('backups.code');
Route::post('/backups/tenants/{tenant}', [Admin\BackupController::class, 'tenant'])->name('backups.tenant');
Route::get('/users', [Admin\AdminUserController::class, 'index'])->name('users.index');
Route::get('/users/{user}', [Admin\AdminUserController::class, 'show'])->name('users.show');
Route::get('/users/{user}/edit', [Admin\AdminUserController::class, 'edit'])->name('users.edit');
Route::put('/users/{user}', [Admin\AdminUserController::class, 'update'])->name('users.update');
Route::delete('/users/{user}', [Admin\AdminUserController::class, 'destroy'])->name('users.destroy');
Route::get('/tenants', [Admin\AdminTenantController::class, 'index'])->name('tenants.index');
Route::get('/tenants/neu', [Admin\AdminTenantController::class, 'create'])->name('tenants.create');
Route::post('/tenants', [Admin\AdminTenantController::class, 'store'])->name('tenants.store');
Route::get('/tenants/{tenant}', [Admin\AdminTenantController::class, 'show'])->name('tenants.show');
Route::get('/tenants/{tenant}/edit', [Admin\AdminTenantController::class, 'edit'])->name('tenants.edit');
Route::put('/tenants/{tenant}', [Admin\AdminTenantController::class, 'update'])->name('tenants.update');
Route::delete('/tenants/{tenant}', [Admin\AdminTenantController::class, 'destroy'])->name('tenants.destroy');
Route::get('/tenants/{tenant}/modules', [Admin\AdminTenantController::class, 'modules'])->name('tenants.modules');
Route::put('/tenants/{tenant}/modules', [Admin\AdminTenantController::class, 'updateModules'])->name('tenants.update-modules');
