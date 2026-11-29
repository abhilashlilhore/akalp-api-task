<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Api\ReportController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    // Customer & Admin dono ke liye (Service automatically role ke hisab se filter karegi)
    Route::get('/products', [ProductController::class, 'index']);

    // Sirf Admin ke liye
    Route::middleware('admin')->group(function () {
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
    });
});

// auth:sanctum middleware group ke andar add karein:
Route::get('/orders', [OrderController::class, 'index']);
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{order}', [OrderController::class, 'show']);

// Public Webhook route (no auth:sanctum, secured via X-Signature HMAC)
Route::post('/webhooks/payment', [PaymentWebhookController::class, 'handle']);

// Admin middleware group ke andar add karein:
Route::get('/reports/top-products', [ReportController::class, 'topProducts']);