<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\XenditPaymentsWebhookController;
use App\Http\Controllers\DitusiWebhookController;

// Xendit Webhook
Route::post('xendit-payments-webhook', XenditPaymentsWebhookController::class)->name('xendit.payments.webhook');
Route::post('xendit-webhook', [PaymentController::class, 'handleWebhook'])->name('xendit.webhook');

// DITUSI Webhooks — diblokir (503) selama TOPUP_ENABLED=false
Route::middleware('topup.enabled')->group(function () {
    Route::post('ditusi/callback/transaction', [DitusiWebhookController::class, 'handleTransactionWebhook'])->name('ditusi.webhook.transaction');
    Route::post('ditusi/callback/product', [DitusiWebhookController::class, 'handleProductWebhook'])->name('ditusi.webhook.product');
});