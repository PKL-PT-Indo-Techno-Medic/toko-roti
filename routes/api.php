<?php

use App\Http\Controllers\Api\WebhookWhatsAppController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/webhook/whatsapp', [WebhookWhatsAppController::class, 'verify']);
Route::post('/webhook/whatsapp', [WebhookWhatsAppController::class, 'receive']);
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
