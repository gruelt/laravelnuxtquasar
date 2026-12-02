<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdatePreferencesRequest;
use App\Http\Resources\UserResource;

class ApiPreferencesController extends Controller
{
    /**
     * Update theme and locale preferences.
     */
    public function update(UpdatePreferencesRequest $request): UserResource
    {
        $user = $request->user();

        $user->forceFill($request->validated())->save();

        return new UserResource($user->load('roles'));
    }
}
