<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['app' => 'ONENI', 'status' => 'ok']));

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware(['auth:sanctum', 'not.suspended'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::middleware('approved')->group(function () {
        // TEMPORARY role probes for testing role boundaries. Removed in Phase 9.
        Route::get('/probe/admin', fn () => ['ok' => true])->middleware('role:admin');
        Route::get('/probe/supervisor', fn () => ['ok' => true])->middleware('role:supervisor');
        Route::get('/probe/student', fn () => ['ok' => true])->middleware('role:student');
        Route::get('/probe/industry-expert', fn () => ['ok' => true])->middleware('role:industry_expert');
    });
});