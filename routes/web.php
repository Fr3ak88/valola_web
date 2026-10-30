<?php

use App\Http\Controllers\Customer\Auth\CentralLoginController;
use App\Http\Controllers\Otl\OtlChunkController;
use App\Http\Controllers\Otl\OtlPublicController;
use App\Http\Controllers\ServiceJobMaterialController;
use App\Http\Middleware\EnsureUserModule;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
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

    Route::get('otl/public/link/{token}', [OtlPublicController::class, 'link'])->name('otl.public.link');
    Route::post('otl/public/link/{token}/open', [OtlPublicController::class, 'open'])->middleware('throttle:10,1')->name('otl.public.link.open');
    Route::post('otl/public/link/{token}/resume', [OtlPublicController::class, 'resume'])->middleware('throttle:10,1')->name('otl.public.link.resume');
    Route::post('otl/public/link/{token}/files/{file}/targets', [OtlPublicController::class, 'downloadTargets'])->middleware('throttle:30,1')->name('otl.public.link.targets');
    Route::post('otl/public/link/{token}/done', [OtlPublicController::class, 'done'])->middleware('throttle:10,1')->name('otl.public.link.done');

    Route::get('otl/public/request/{token}', [OtlPublicController::class, 'request'])->name('otl.public.request');
    Route::post('otl/public/request/{token}/answer', [OtlPublicController::class, 'answer'])->middleware('throttle:10,1')->name('otl.public.request.answer');
    Route::post('otl/public/request/{token}/upload', [OtlPublicController::class, 'startUpload'])->middleware('throttle:10,1')->name('otl.public.request.upload');
    Route::post('otl/public/request/{token}/files/{file}/targets', [OtlPublicController::class, 'uploadTargets'])->middleware('throttle:30,1')->name('otl.public.request.targets');
    Route::post('otl/public/request/{token}/files/{file}/complete', [OtlPublicController::class, 'uploadComplete'])->middleware('throttle:30,1')->name('otl.public.request.complete');
    Route::post('otl/public/request/{token}/finish', [OtlPublicController::class, 'finishUpload'])->middleware('throttle:10,1')->name('otl.public.request.finish');

    Route::prefix('otl/chunks')->middleware('signed')->withoutMiddleware(PreventRequestForgery::class)->group(function () {
        Route::put('/{file}/{chunk}', [OtlChunkController::class, 'put'])->whereNumber('chunk')->name('otl.chunk.put');
        Route::get('/{file}/{chunk}', [OtlChunkController::class, 'get'])->whereNumber('chunk')->name('otl.chunk.get');
    });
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
