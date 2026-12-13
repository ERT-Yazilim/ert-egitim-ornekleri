<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\MenuItemController;
use App\Http\Controllers\Admin\QrController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuController;
use Illuminate\Support\Facades\Route;

// Herkese açık: müşterinin telefonunda açılan menü.
Route::get('/menu', MenuController::class);

// Şifre denemelerine karşı dakikada 5 giriş.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Yönetim: "Authorization: Bearer <token>" ister.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::prefix('admin')->group(function () {
        Route::apiResource('categories', CategoryController::class)->except('show');
        Route::apiResource('menu-items', MenuItemController::class)->only(['store', 'update', 'destroy']);
        Route::get('/qr', QrController::class);
    });
});
