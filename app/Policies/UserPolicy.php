<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;

class UserPolicy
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
     * Managers may list users.
     */
    public function viewAny(User $user): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($query) => $query->where('name', Role::Manager))
            ->exists();
    }

    /**
     * Managers may manage the manager/user roles of non-admins, never admin.
     *
     * @param  list<string>  $roleNames
     */
    public function updateRoles(User $actor, User $target, array $roleNames): bool
    {
        $actorIsManager = RoleUser::query()
            ->where('user_id', $actor->id)
            ->whereHas('role', fn ($query) => $query->where('name', Role::Manager))
            ->exists();

        $targetIsAdmin = RoleUser::query()
            ->where('user_id', $target->id)
            ->whereHas('role', fn ($query) => $query->where('name', Role::Admin))
            ->exists();

        return $actorIsManager && ! $targetIsAdmin && ! in_array(Role::Admin, $roleNames, true);
    }
}
