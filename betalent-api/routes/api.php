<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\GatewayController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\TransactionController;

// Public Routes
Route::post('/login', [AuthController::class, 'login']);
Route::post('/checkout', [CheckoutController::class, 'process']);

// Private Routes (Logged in)
Route::middleware('auth:sanctum')->group(function () {

    // ADMIN, MANAGER specific routes
    Route::middleware('role:ADMIN,MANAGER')->group(function () {
        Route::patch('/gateways/{gateway}/toggle', [GatewayController::class, 'toggle']);
        Route::patch('/gateways/{gateway}/priority', [GatewayController::class, 'priority']);
        Route::apiResource('users', UserController::class);
    });

    // ADMIN, MANAGER, FINANCE specific routes (Products Management)
    Route::middleware('role:ADMIN,MANAGER,FINANCE')->group(function () {
        Route::apiResource('products', ProductController::class);
    });

    // ADMIN, FINANCE specific routes (Refund)
    Route::middleware('role:ADMIN,FINANCE')->group(function () {
        Route::post('/transactions/{transaction}/refund', [TransactionController::class, 'refund']);
    });

    // Any logged-in user can query lists (as per implicit "manage what remains")
    // If needed this could be restricted to ADMIN, MANAGER or FINANCE.
    // For now, any authenticated token bearer has access:
    Route::get('/clients', [ClientController::class, 'index']);
    Route::get('/clients/{client}', [ClientController::class, 'show']);
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show']);
    Route::get('/gateways', [GatewayController::class, 'index']);
});
