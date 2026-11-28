<?php

use App\Http\Controllers\Api\V1\Guest\GuestMenuController;
use App\Http\Controllers\Api\V1\Guest\GuestOrderController;
use App\Http\Controllers\Api\V1\Guest\QrSessionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Digital In-Room Dining (IRD) REST API v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function (): void {
    // Public API Health & Metadata
    Route::get('/health', function () {
        return response()->json([
            'status' => 'ok',
            'hotel' => config('ird.hotel_name'),
            'currency' => config('ird.currency'),
            'timestamp' => now()->toIso8601String(),
        ]);
    });

    // Guest QR Entry (Unauthenticated until suite QR token is validated)
    Route::prefix('guest')->group(function (): void {
        Route::get('/demo-rooms', [QrSessionController::class, 'demoRooms']);
        Route::post('/sessions/start', [QrSessionController::class, 'start']);

        // Protected by VerifyRoomToken middleware (Occupied room + valid dynamic session_token)
        Route::middleware('verify.room.token')->group(function (): void {
            Route::get('/session', [QrSessionController::class, 'current']);
            Route::get('/menu', [GuestMenuController::class, 'index']);
            Route::get('/orders', [GuestOrderController::class, 'index']);
            Route::get('/orders/{uuid}', [GuestOrderController::class, 'show']);
            Route::post('/orders/{uuid}/tray-pickup', [GuestOrderController::class, 'requestTrayPickup']);
        });

        // High-trust endpoints enforcing optional/required 4-digit check-in PIN verification
        Route::middleware('verify.room.token:require_pin')->group(function (): void {
            Route::post('/sessions/verify-pin', [QrSessionController::class, 'verifyPin']);
            Route::post('/orders', [GuestOrderController::class, 'store']);
        });
    });

    // Authenticated Staff Identity (Sanctum)
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/staff/me', function (Request $request) {
            return response()->json([
                'user' => $request->user()->load('roles:id,name'),
            ]);
        });
    });
});
