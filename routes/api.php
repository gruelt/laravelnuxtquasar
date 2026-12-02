<?php

use App\Http\Controllers\Api\Auth\ApiEmailVerificationController;
use App\Http\Controllers\Api\Auth\ApiLoginController;
use App\Http\Controllers\Api\Auth\ApiLogoutController;
use App\Http\Controllers\Api\Auth\ApiPasswordResetController;
use App\Http\Controllers\Api\Auth\ApiRegisterController;
use App\Http\Controllers\Api\Auth\ApiTwoFactorChallengeController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/register', ApiRegisterController::class)->name('api.register');
    Route::post('/login', ApiLoginController::class)->middleware('throttle:login')->name('api.login');
    Route::post('/two-factor-challenge', ApiTwoFactorChallengeController::class)->middleware('throttle:6,1')->name('api.two-factor-challenge');
    Route::post('/forgot-password', [ApiPasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::post('/reset-password', [ApiPasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update.api');
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', fn (Request $request): UserResource => new UserResource($request->user()->load('roles')));

    Route::post('/auth/logout', [ApiLogoutController::class, 'logout'])->name('api.logout');
    Route::post('/auth/logout-others', [ApiLogoutController::class, 'logoutOthers'])->name('api.logout-others');

    Route::post('/auth/email/verify', [ApiEmailVerificationController::class, 'verify'])->name('api.verification.verify');
    Route::post('/auth/email/verification-notification', [ApiEmailVerificationController::class, 'resend'])->middleware('throttle:6,1')->name('api.verification.send');

    Route::middleware(['verified', 'two-factor.enforced'])->group(function (): void {
        //
    });
});
