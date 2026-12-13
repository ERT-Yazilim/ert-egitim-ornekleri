<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// Bütün API kiracının alan adında çalışır: önce kiracı bulunur, sonra giriş kontrol edilir.
Route::middleware('tenant')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);

        // Abonelik iptal olsa da bu adresler açık kalır: kiracı ödemeyi buradan yapar.
        Route::prefix('billing')->controller(BillingController::class)->group(function () {
            Route::get('/', 'show');
            Route::put('/card', 'card');
            Route::post('/plan', 'changePlan');
            Route::post('/cancel', 'cancel');
            Route::post('/resume', 'resume');
        });

        Route::middleware('subscribed')->group(function () {
            Route::apiResource('sites', SiteController::class);
        });
    });
});
