<?php

use Illuminate\Support\Facades\Route;

// Strictly headless REST API — no Blade views or Inertia pages.
Route::get('/', function () {
    return response()->json([
        'service' => config('ird.hotel_name').' — Digital IRD API',
        'version' => 'v1',
        'status' => 'operational',
        'timestamp' => now()->toIso8601String(),
    ]);
});
