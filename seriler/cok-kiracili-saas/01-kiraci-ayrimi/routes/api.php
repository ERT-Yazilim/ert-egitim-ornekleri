<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// Bütün API kiracının alan adında çalışır: önce kiracı bulunur, sonra giriş kontrol edilir.
Route::middleware('tenant')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::apiResource('sites', SiteController::class);
    });
});
