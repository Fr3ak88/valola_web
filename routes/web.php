<?php

use App\Http\Controllers\Customer\Auth\CentralLoginController;
use App\Http\Controllers\ServiceJobMaterialController;
use App\Http\Middleware\EnsureUserModule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

require __DIR__.'/web/auth.php';

Route::post('/locale', function (Request $request) {
    $data = $request->validate(['locale' => 'required|in:de,en']);
    $request->session()->put('locale', $data['locale']);

    return back();
})->name('locale.update');

Route::domain('valola.de')->prefix('customer')->name('customer.central.')->group(function () {
    Route::get('/login', [CentralLoginController::class, 'show'])->name('login');
    Route::post('/login', [CentralLoginController::class, 'store'])->middleware('throttle:5,1');
});

require __DIR__.'/web/customer-portal.php';
require __DIR__.'/web/public.php';

Route::middleware('tenant')->group(function () {
    Route::get('documents/share/{token}', [\App\Http\Controllers\Document\PublicDocumentShareController::class, 'show'])->name('documents.share.show');
    Route::post('documents/share/{token}', [\App\Http\Controllers\Document\PublicDocumentShareController::class, 'consume'])->middleware('throttle:10,1')->name('documents.share.consume');
    Route::get('otl/share/{token}', [\App\Http\Controllers\OneTimeLink\PublicOneTimeLinkController::class, 'show'])->name('otl.share.show');
    Route::post('otl/share/{token}', [\App\Http\Controllers\OneTimeLink\PublicOneTimeLinkController::class, 'consume'])->middleware('throttle:10,1')->name('otl.share.consume');
});

Route::middleware(['auth', 'tenant', 'avv', 'offline-sync'])->group(function () {
    require __DIR__.'/web/tenant/core.php';

    Route::middleware(['payment', EnsureUserModule::class])->group(function () {
        Route::delete('service-job-materials/{material}', [ServiceJobMaterialController::class, 'destroy'])->name('service-job-materials.destroy');
        require __DIR__.'/web/tenant/app.php';
        require __DIR__.'/web/tenant/billing.php';
        require __DIR__.'/web/tenant/integrations.php';
        require __DIR__.'/web/tenant/email.php';
        require __DIR__.'/web/tenant/import-export.php';
        require __DIR__.'/web/tenant/support-and-team.php';
        require __DIR__.'/web/tenant/documents.php';
        require __DIR__.'/web/tenant/otl.php';
        require __DIR__.'/web/tenant/projectplannung.php';
        require __DIR__.'/web/tenant/zeiterfassung.php';
        require __DIR__.'/web/tenant/maintenance.php';
        require __DIR__.'/web/tenant/field-service.php';
    });
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'superadmin'])->group(function () {
    require __DIR__.'/web/admin.php';
});
