<?php

use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Billing\PaymentController;
use App\Http\Controllers\PushSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::post('/notifications/{notificationId}/read', [NotificationController::class, 'read'])->name('notifications.read');
Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
Route::delete('/notifications/{notificationId}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
Route::get('/push/public-key', [PushSubscriptionController::class, 'publicKey'])->name('push.public-key');
Route::post('/push/subscriptions', [PushSubscriptionController::class, 'store'])->name('push.subscriptions.store');
Route::delete('/push/subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push.subscriptions.destroy');
Route::get('/payment', [PaymentController::class, 'show'])->name('payment.show');
Route::post('/payment/checkout', [PaymentController::class, 'checkout'])->name('payment.checkout');
Route::get('/payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');
