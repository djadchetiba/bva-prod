<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AgencyController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderMemberController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\TestController;
use Illuminate\Support\Facades\Route;


Route::prefix('auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

// Move services route outside auth middleware to prevent recursion
Route::get('/services', [ServiceController::class, 'index']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::middleware('role:admin')->apiResource('users', UserController::class);
    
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

    Route::get('/agencies', [AgencyController::class, 'index']);
    Route::get('/agencies/{agency}', [AgencyController::class, 'show'])->middleware('role:admin,agent');
    Route::get('/agencies/{agency}/overview', [AgencyController::class, 'overview'])->middleware('role:admin,agent');
    Route::middleware('role:admin')->group(function (): void {
        Route::post('/agencies', [AgencyController::class, 'store']);
        Route::put('/agencies/{agency}', [AgencyController::class, 'update']);
        Route::delete('/agencies/{agency}', [AgencyController::class, 'destroy']);
        Route::patch('/agencies/{agency}/toggle-visibility', [AgencyController::class, 'toggleVisibility']);
    });
    // Agency services - agents can add/edit on visible agencies
    Route::middleware('role:admin,agent')->group(function (): void {
        Route::get('/agencies/{agency}/services/{service}', [AgencyController::class, 'showService']);
        Route::post('/agencies/{agency}/services', [AgencyController::class, 'storeService']);
        Route::put('/agencies/{agency}/services/{service}', [AgencyController::class, 'updateService']);
    });
    Route::delete('/agencies/{agency}/services/{service}', [AgencyController::class, 'destroyService'])->middleware('role:admin');
    // Agency sub-services - admin only
    Route::middleware('role:admin')->group(function (): void {
        Route::post('/agencies/{agency}/sub-services', [AgencyController::class, 'storeSubService']);
        Route::put('/agencies/{agency}/sub-services/{subService}', [AgencyController::class, 'updateSubService']);
        Route::delete('/agencies/{agency}/sub-services/{subService}', [AgencyController::class, 'destroySubService']);
    });

    Route::get('/reports/services-breakdown', [ReportController::class, 'servicesBreakdown']);
    Route::get('/reports/summary', [ReportController::class, 'summary']);
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/activity', [ActivityLogController::class, 'index'])->middleware('role:admin');
});
