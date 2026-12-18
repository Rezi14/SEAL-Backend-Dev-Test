<?php

use App\Http\Controllers\Api\V1\AdminLeaveRequestController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\GoogleAuthController;
use App\Http\Controllers\Api\V1\LeaveBalanceController;
use App\Http\Controllers\Api\V1\LeaveRequestController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', fn () => response()->json([
        'success' => true,
        'message' => 'SEAL Leave Management API is running.',
        'timestamp' => now()->toIso8601String(),
    ]));

    // Authentication (Public)
    Route::prefix('auth')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);

        // Google OAuth 2.0 (Stateless)
        Route::get('/google/redirect', [GoogleAuthController::class, 'redirect']);
        Route::get('/google/callback', [GoogleAuthController::class, 'callback']);
        Route::post('/google/token', [GoogleAuthController::class, 'tokenLogin']);
    });

    // Authenticated Endpoints
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::prefix('auth')->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
        });

        // Employee & Admin self-service leave endpoints
        Route::middleware('role:employee,admin')->group(function (): void {
            Route::get('/leave-balances/me', [LeaveBalanceController::class, 'me']);

            Route::get('/leave-requests', [LeaveRequestController::class, 'index']);
            Route::post('/leave-requests', [LeaveRequestController::class, 'store']);
            Route::get('/leave-requests/{id}', [LeaveRequestController::class, 'show'])
                ->whereNumber('id');
            Route::get('/leave-requests/{id}/attachment', [LeaveRequestController::class, 'downloadAttachment'])
                ->whereNumber('id');
        });

        // Admin-only management endpoints
        Route::prefix('admin')
            ->middleware('role:admin')
            ->group(function (): void {
                Route::get('/leave-requests', [AdminLeaveRequestController::class, 'index']);
                Route::get('/leave-requests/{id}', [AdminLeaveRequestController::class, 'show'])
                    ->whereNumber('id');
                Route::patch('/leave-requests/{id}/approve', [AdminLeaveRequestController::class, 'approve'])
                    ->whereNumber('id');
                Route::patch('/leave-requests/{id}/reject', [AdminLeaveRequestController::class, 'reject'])
                    ->whereNumber('id');

                Route::get('/employees/{employeeId}/leave-balance', [LeaveBalanceController::class, 'showForEmployee'])
                    ->whereNumber('employeeId');
            });
    });
});
