<?php

use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', fn (Request $request): UserResource => new UserResource($request->user()->load('roles')));

    Route::middleware(['verified', 'two-factor.enforced'])->group(function (): void {
        //
    });
});
