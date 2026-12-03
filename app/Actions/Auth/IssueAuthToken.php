<?php

namespace App\Actions\Auth;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class IssueAuthToken
{
    /**
     * Create a personal access token for the user and return the SPA payload.
     *
     * When an impersonator is given, the token records the admin acting as the user.
     */
    public function handle(User $user, string $deviceName, int $status = 200, ?User $impersonator = null): JsonResponse
    {
        $newToken = $user->createToken($deviceName);

        if ($impersonator !== null) {
            $newToken->accessToken->forceFill(['impersonator_id' => $impersonator->id])->save();
        }

        $user->withAccessToken($newToken->accessToken);

        return response()->json([
            'token' => $newToken->plainTextToken,
            'user' => (new UserResource($user->load('roles')))->resolve(),
        ], $status);
    }
}
