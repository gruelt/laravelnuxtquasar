<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;

class TwoFactorRequirement
{
    /**
     * Whether the user holds a role for which two-factor authentication is mandatory.
     */
    public static function appliesTo(User $user): bool
    {
        /** @var array<int, string> $requiredRoles */
        $requiredRoles = Setting::getValue(Setting::TwoFactorRequiredRoles, []);

        if ($requiredRoles === []) {
            return false;
        }

        return $user->roles()->whereIn('name', $requiredRoles)->exists();
    }
}
