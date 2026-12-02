<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class ApiPasswordController extends Controller
{
    /**
     * Update the password and revoke every other token.
     */
    public function update(Request $request, UpdatesUserPasswords $updater): UserResource
    {
        $user = $request->user();

        $updater->update($user, $request->all());

        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return new UserResource($user->fresh()->load('roles'));
    }
}
