<?php

use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

// Bağlantıyı denemek için: GET /api/ping
Route::get('/ping', fn () => ['durum' => 'ok', 'zaman' => now()->toIso8601String()]);

// GET, POST /api/tasks · PATCH, DELETE /api/tasks/{task}
Route::apiResource('tasks', TaskController::class)->except('show');
