<?php

use App\Http\Controllers\Api\Auth\StaffAuthController;
use App\Http\Controllers\Api\Ird\KitchenController;
use App\Http\Controllers\Api\Ird\MenuController;
use App\Http\Controllers\Api\Ird\OrderController;
use App\Http\Controllers\Api\V1\Guest\QrSessionController;
use App\Http\Controllers\Api\Webhook\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Digital In-Room Dining (IRD) REST API Routes
|--------------------------------------------------------------------------
*/

// Public Health Check
Route::get('/v1/health', function () {
    return response()->json([
        'status' => 'ok',
        'hotel' => config('ird.hotel_name'),
        'currency' => config('ird.currency'),
        'timestamp' => now()->toIso8601String(),
    ]);
});

/*
|--------------------------------------------------------------------------
| Staff Authentication (Laravel Sanctum)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function (): void {
    Route::post('/login', [StaffAuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [StaffAuthController::class, 'me']);
        Route::post('/logout', [StaffAuthController::class, 'logout']);
    });
});

/*
|--------------------------------------------------------------------------
| Phase 3 Core IRD RESTful Endpoints (/api/ird/*)
|--------------------------------------------------------------------------
*/
Route::prefix('ird')->group(function (): void {
    // Public / Guest Menu Catalog (active categories & items including is_sold_out)
    Route::get('/menu', [MenuController::class, 'index']);

    // Guest QR Session Protected Order Endpoints
    Route::middleware('verify.room.token')->group(function (): void {
        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{uuid}', [OrderController::class, 'show']);
        Route::post('/orders/{uuid}/cancel', [OrderController::class, 'cancel']);
        Route::post('/orders/{uuid}/tray-pickup', [OrderController::class, 'requestTrayPickup']);
    });

    // Order Placement (VerifyRoomToken + optional/required Check-In PIN)
    Route::middleware('verify.room.token:require_pin')->group(function (): void {
        Route::post('/orders', [OrderController::class, 'store']);
    });

    // Kitchen Display System (KDS) & Butler Operations (Sanctum + RBAC)
    Route::middleware(['auth:sanctum', 'role:super_admin|manager|kitchen|butler'])
        ->prefix('kitchen')
        ->group(function (): void {
            Route::get('/orders', [KitchenController::class, 'index']);
            Route::patch('/orders/{uuid}/status', [KitchenController::class, 'updateStatus']);
            Route::patch('/menu-items/{menuItem}/stock', [KitchenController::class, 'updateItemStock']);
        });
});

/*
|--------------------------------------------------------------------------
| Telegram Bot Webhook (Inline Keyboard Callbacks)
|--------------------------------------------------------------------------
*/
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle']);

/*
|--------------------------------------------------------------------------
| Guest v1 Compatibility Routes (Used by Vue 3 Guest QR Dining Portal)
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function (): void {
    Route::prefix('guest')->group(function (): void {
        Route::get('/demo-rooms', [QrSessionController::class, 'demoRooms']);
        Route::post('/sessions/start', [QrSessionController::class, 'start']);

        Route::middleware('verify.room.token')->group(function (): void {
            Route::get('/session', [QrSessionController::class, 'current']);
            Route::patch('/session/language', [QrSessionController::class, 'updateLanguage']);
            Route::get('/menu', [MenuController::class, 'index']);
            Route::get('/orders', [OrderController::class, 'index']);
            Route::get('/orders/{uuid}', [OrderController::class, 'show']);
            Route::post('/orders/{uuid}/cancel', [OrderController::class, 'cancel']);
            Route::post('/orders/{uuid}/tray-pickup', [OrderController::class, 'requestTrayPickup']);
        });

        Route::middleware('verify.room.token:require_pin')->group(function (): void {
            Route::post('/sessions/verify-pin', [QrSessionController::class, 'verifyPin']);
            Route::post('/orders', [OrderController::class, 'store']);
        });
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/staff/me', [StaffAuthController::class, 'me']);
    });
});
