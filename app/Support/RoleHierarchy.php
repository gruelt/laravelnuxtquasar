<?php

namespace App\Support;

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;

class RoleHierarchy
{
    /**
     * Whether the user holds the admin role.
     */
    public function isAdmin(User $user): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($query) => $query->where('name', Role::Admin))
            ->exists();
    }

    /**
     * The highest level among the user's roles, or 0 when they hold none.
     */
    public function highestLevel(User $user): int
    {
        return (int) RoleUser::query()
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $user->id)
            ->max('roles.level');
    }

    /**
     * The level an actor manages roles at, or null when unrestricted (admins).
     */
    public function actorLevel(User $actor): ?int
    {
        return $this->isAdmin($actor) ? null : $this->highestLevel($actor);
    }

    /**
     * Names of the active roles an actor at the given level may add or remove, lowest level first.
     *
     * @return list<string>
     */
    public function assignableRoleNames(?int $actorLevel): array
    {
        return Role::query()
            ->where('active', true)
            ->when($actorLevel !== null, fn ($query) => $query->where('level', '<=', $actorLevel))
            ->orderBy('level')
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }
}
