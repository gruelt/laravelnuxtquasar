<?php

namespace App\Support;

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

class Impersonation
{
    /**
     * The admin impersonating the user through the token of the current request, if any.
     */
    public static function impersonatorOf(User $user): ?User
    {
        $token = $user->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return null;
        }

        $impersonatorId = $token->getAttribute('impersonator_id');

        if (! is_numeric($impersonatorId)) {
            return null;
        }

        return User::query()->find((int) $impersonatorId);
    }
}
