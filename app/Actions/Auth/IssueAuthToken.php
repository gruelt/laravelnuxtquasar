<?php

namespace App\Actions\Auth;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class IssueAuthToken
{
    /**
     * Create a personal access token for the user and return the SPA payload.
     */
    public function handle(User $user, string $deviceName, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken($deviceName)->plainTextToken,
            'user' => (new UserResource($user->load('roles')))->resolve(),
        ], $status);
    }
}
