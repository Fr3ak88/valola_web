<?php

use App\Http\Controllers\Billing\PaymentController;
use App\Http\Controllers\Email\EmailClientOAuthController;
use App\Http\Controllers\Email\EmailStorageAddOnController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/mollie', [PaymentController::class, 'webhook'])->name('payment.webhook');
Route::post('/webhooks/mollie/email-storage', [EmailStorageAddOnController::class, 'webhook'])->name('email-storage.webhook');
Route::get('/', fn () => view('welcome'))->name('home');
Route::view('/impressum', 'legal', ['title' => __('shared.imprint'), 'legalTextUrl' => 'https://itrk.legal/stL.0.nAY-de-iframe.html'])->name('legal.imprint');
Route::view('/datenschutz', 'legal', ['title' => __('shared.privacy'), 'legalTextUrl' => 'https://itrk.legal/stL.8U.nAY-iframe.html'])->name('legal.privacy');
Route::view('/agb', 'legal', ['title' => __('shared.terms'), 'legalTextUrl' => 'https://itrk.legal/stL.2Y.nAY-iframe.html'])->name('legal.terms');
Route::get('/oauth/email-client/{provider}/callback', [EmailClientOAuthController::class, 'callback'])->name('email-client.oauth.callback');
