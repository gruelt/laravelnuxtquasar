<?php

use App\Http\Controllers\Api\ApiAccountController;
use App\Http\Controllers\Api\ApiAvatarController;
use App\Http\Controllers\Api\ApiImpersonationController;
use App\Http\Controllers\Api\ApiPasswordController;
use App\Http\Controllers\Api\ApiPreferencesController;
use App\Http\Controllers\Api\ApiProfileController;
use App\Http\Controllers\Api\ApiRoleController;
use App\Http\Controllers\Api\ApiSettingController;
use App\Http\Controllers\Api\ApiTokenController;
use App\Http\Controllers\Api\ApiTwoFactorController;
use App\Http\Controllers\Api\ApiUserController;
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
    Route::post('/register', ApiRegisterController::class)->middleware('throttle:6,1')->name('api.register');
    Route::post('/login', ApiLoginController::class)->middleware('throttle:login')->name('api.login');
    Route::post('/two-factor-challenge', ApiTwoFactorChallengeController::class)->middleware('throttle:6,1')->name('api.two-factor-challenge');
    Route::post('/forgot-password', [ApiPasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::post('/reset-password', [ApiPasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update.api');
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', fn (Request $request): UserResource => new UserResource($request->user()->load('roles')));

    Route::post('/auth/logout', [ApiLogoutController::class, 'logout'])->name('api.logout');
    Route::post('/auth/logout-others', [ApiLogoutController::class, 'logoutOthers'])->name('api.logout-others');
    Route::delete('/auth/impersonate', [ApiImpersonationController::class, 'destroy'])->name('api.impersonate.leave');

    Route::post('/auth/email/verify', [ApiEmailVerificationController::class, 'verify'])->name('api.verification.verify');
    Route::post('/auth/email/verification-notification', [ApiEmailVerificationController::class, 'resend'])->middleware('throttle:6,1')->name('api.verification.send');

    Route::middleware('verified')->group(function (): void {
        Route::post('/user/two-factor', [ApiTwoFactorController::class, 'enable'])->middleware('throttle:password-check')->name('api.two-factor.enable');
        Route::post('/user/two-factor/confirm', [ApiTwoFactorController::class, 'confirm'])->middleware('throttle:password-check')->name('api.two-factor.confirm');
        Route::post('/user/two-factor/recovery-codes/show', [ApiTwoFactorController::class, 'showRecoveryCodes'])->middleware('throttle:password-check')->name('api.two-factor.recovery-codes.show');
        Route::post('/user/two-factor/recovery-codes', [ApiTwoFactorController::class, 'regenerateRecoveryCodes'])->middleware('throttle:password-check')->name('api.two-factor.recovery-codes.regenerate');
        Route::delete('/user/two-factor', [ApiTwoFactorController::class, 'disable'])->middleware('throttle:password-check')->name('api.two-factor.disable');
    });

    Route::middleware(['verified', 'two-factor.enforced'])->group(function (): void {
        Route::put('/user/profile', [ApiProfileController::class, 'update'])->name('api.profile.update');
        Route::put('/user/password', [ApiPasswordController::class, 'update'])->middleware('throttle:password-check')->name('api.password.update');
        Route::post('/user/avatar', [ApiAvatarController::class, 'store'])->name('api.avatar.store');
        Route::delete('/user/avatar', [ApiAvatarController::class, 'destroy'])->name('api.avatar.destroy');
        Route::put('/user/preferences', [ApiPreferencesController::class, 'update'])->name('api.preferences.update');
        Route::delete('/user', [ApiAccountController::class, 'destroy'])->middleware('throttle:password-check')->name('api.account.destroy');
        Route::get('/user/tokens', [ApiTokenController::class, 'index'])->name('api.tokens.index');
        Route::delete('/user/tokens/{tokenId}', [ApiTokenController::class, 'destroy'])->whereNumber('tokenId')->name('api.tokens.destroy');

        Route::prefix('admin')->group(function (): void {
            Route::get('/users', [ApiUserController::class, 'index'])->name('api.admin.users.index');
            Route::put('/users/{user}/roles', [ApiUserController::class, 'updateRoles'])->whereNumber('user')->name('api.admin.users.roles.update');
            Route::post('/users/{user}/impersonate', [ApiImpersonationController::class, 'store'])->whereNumber('user')->name('api.admin.users.impersonate');
            Route::get('/roles', [ApiRoleController::class, 'index'])->name('api.admin.roles.index');
            Route::get('/settings', [ApiSettingController::class, 'show'])->name('api.admin.settings.show');
            Route::put('/settings', [ApiSettingController::class, 'update'])->name('api.admin.settings.update');
        });
    });
});
