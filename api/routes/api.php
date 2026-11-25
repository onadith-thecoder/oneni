<?php

use App\Http\Controllers\Api\Admin\VerificationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\PasswordController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['app' => 'ONENI', 'status' => 'ok']));

// Public
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/forgot-password', [PasswordController::class, 'forgot'])->middleware('throttle:password-reset');
Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:password-reset');
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

// Logged in (pending, rejected and approved users; suspended users are blocked)
Route::middleware(['auth:sanctum', 'not.suspended'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/change-password', [PasswordController::class, 'change'])->middleware('throttle:change-password');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:verification-email');

    Route::get('/documents/requirements', [DocumentController::class, 'requirements']);
    Route::get('/documents', [DocumentController::class, 'index']);
    Route::post('/documents', [DocumentController::class, 'store'])->middleware('throttle:document-upload');

    // Approved users only
    Route::middleware('approved')->group(function () {
        // TEMPORARY role probes. Removed in Phase 9.
        Route::get('/probe/admin', fn () => ['ok' => true])->middleware('role:admin');
        Route::get('/probe/supervisor', fn () => ['ok' => true])->middleware('role:supervisor');
        Route::get('/probe/student', fn () => ['ok' => true])->middleware('role:student');
        Route::get('/probe/industry-expert', fn () => ['ok' => true])->middleware('role:industry_expert');

        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('/verifications', [VerificationController::class, 'index']);
            Route::get('/users/{user}', [VerificationController::class, 'show']);
            Route::get('/documents/{document}', [VerificationController::class, 'document']);
            Route::post('/users/{user}/approve', [VerificationController::class, 'approve']);
            Route::post('/users/{user}/reject', [VerificationController::class, 'reject']);
        });
    });
});