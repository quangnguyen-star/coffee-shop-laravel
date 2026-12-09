<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

// Served under the /v1/api prefix (see bootstrap/app.php); the api group has no CSRF.

Route::post('/login', [AuthController::class, 'login']);

Route::get('/items', [ItemController::class, 'index']);
Route::get('/items/{id}', [ItemController::class, 'show']);

Route::middleware(['api.auth', 'api.staff'])->group(function () {
    Route::post('/items', [ItemController::class, 'store']);
    Route::put('/items/{id}', [ItemController::class, 'update']);
    Route::delete('/items/{id}', [ItemController::class, 'destroy']);
});

// ---- W3 APPENDS POST /v1/api/orders BELOW THIS LINE ----

Route::post('/orders', [OrderController::class, 'store'])->middleware('api.auth');
