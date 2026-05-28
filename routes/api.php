<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;

// Xendit Webhook
Route::post('xendit-webhook', [PaymentController::class, 'handleWebhook'])->name('xendit.webhook');