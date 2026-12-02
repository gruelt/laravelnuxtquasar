<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class ApiProfileController extends Controller
{
    /**
     * Update the authenticated user's name and email.
     */
    public function update(Request $request, UpdatesUserProfileInformation $updater): UserResource
    {
        $user = $request->user();

        $updater->update($user, $request->all());

        return new UserResource($user->fresh()->load('roles'));
    }
}
