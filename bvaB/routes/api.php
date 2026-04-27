<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderMemberController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::middleware('role:admin')->apiResource('users', UserController::class);

    Route::get('/services', [ServiceController::class, 'index']);
    Route::middleware('role:admin')->group(function (): void {
        Route::post('/services', [ServiceController::class, 'store']);
        Route::put('/services/{service}', [ServiceController::class, 'update']);
        Route::delete('/services/{service}', [ServiceController::class, 'destroy']);
        Route::patch('/services/{service}/toggle-favorite', [ServiceController::class, 'toggleFavorite']);
    });

    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::get('/orders/{order}/receipt', [OrderController::class, 'receipt']);
    Route::middleware('role:agent,admin')->post('/orders', [OrderController::class, 'store']);
    Route::middleware('role:agent,admin')->put('/orders/{order}', [OrderController::class, 'update']);
    Route::middleware('role:admin')->delete('/orders/{order}', [OrderController::class, 'destroy']);

    Route::post('/orders/{order}/members', [OrderMemberController::class, 'store']);
    Route::put('/orders/{order}/members/{member}', [OrderMemberController::class, 'update']);
    Route::delete('/orders/{order}/members/{member}', [OrderMemberController::class, 'destroy']);

    Route::middleware('role:admin,accountant')->group(function (): void {
        Route::apiResource('transactions', TransactionController::class);
        Route::patch('/transactions/{transaction}/confirm', [TransactionController::class, 'confirm']);
        Route::delete('/transactions/{transaction}/reject', [TransactionController::class, 'reject']);
    });
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->middleware('role:admin');

    Route::get('/reports/services-breakdown', [ReportController::class, 'servicesBreakdown']);
    Route::get('/reports/summary', [ReportController::class, 'summary']);
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/activity', [ActivityLogController::class, 'index'])->middleware('role:admin');
});
