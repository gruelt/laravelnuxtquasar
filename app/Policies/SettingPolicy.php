<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;

class SettingPolicy
{
    /**
     * Grant everything to admins; otherwise defer to the ability method.
     */
    public function before(User $user, string $ability): ?bool
    {
        $isAdmin = RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($query) => $query->where('name', Role::Admin))
            ->exists();

        return $isAdmin ? true : null;
    }

    /**
     * Only admins (granted in before()) may view settings.
     */
    public function view(User $user): bool
    {
        return false;
    }

    /**
     * Only admins (granted in before()) may update settings.
     */
    public function update(User $user): bool
    {
        return false;
    }
}
