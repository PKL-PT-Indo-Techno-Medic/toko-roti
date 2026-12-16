<?php

use App\Http\Controllers\Api\PaymentCallbackController;
use App\Http\Controllers\Api\WebhookWhatsAppController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/webhook/whatsapp', [WebhookWhatsAppController::class, 'verify']);
Route::post('/webhook/whatsapp', [WebhookWhatsAppController::class, 'receive']);
Route::post('/webhook/payment', [PaymentCallbackController::class, 'handleMidtrans']);
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
