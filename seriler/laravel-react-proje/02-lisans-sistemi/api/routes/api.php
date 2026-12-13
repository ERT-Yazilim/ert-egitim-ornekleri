<?php

use App\Http\Controllers\LicenseController;
use App\Http\Controllers\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

// Ödeme sisteminin bildirimi. İmzayla korunuyor, oturum gerekmez.
Route::post('/webhooks/payment', PaymentWebhookController::class);

// Müşteri yazılımının çağırdığı uç noktalar. Anahtar denemelerine karşı
// IP başına dakikada 30 istek.
Route::middleware('throttle:30,1')->prefix('licenses')->group(function () {
    Route::post('/activate', [LicenseController::class, 'activate']);
    Route::post('/verify', [LicenseController::class, 'verify']);
    Route::post('/deactivate', [LicenseController::class, 'deactivate']);
});
