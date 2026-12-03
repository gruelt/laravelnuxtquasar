<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use App\Support\RoleHierarchy;

class UserPolicy
{
    public function __construct(protected RoleHierarchy $roles) {}

    /**
     * Grant everything to admins; otherwise defer to the ability method.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($ability === 'impersonate') {
            return null;
        }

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
     * Non-admin managers may only edit users below their own highest level,
     * and only add or remove roles at or below that level.
     *
     * @param  list<string>  $roleNames  canonical role names requested for the target
     */
    public function updateRoles(User $actor, User $target, array $roleNames): bool
    {
        if (! $this->viewAny($actor)) {
            return false;
        }

        $actorLevel = $this->roles->highestLevel($actor);

        if ($this->roles->highestLevel($target) >= $actorLevel) {
            return false;
        }

        $currentNames = RoleUser::query()
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $target->id)
            ->pluck('roles.name')
            ->all();

        $changedNames = array_values(array_unique(array_merge(
            array_diff($roleNames, $currentNames),
            array_diff($currentNames, $roleNames),
        )));

        if ($changedNames === []) {
            return true;
        }

        $changedRoles = Role::query()->whereIn('name', $changedNames)->get(['name', 'level']);

        return $changedRoles->count() === count($changedNames)
            && $changedRoles->every(fn (Role $role): bool => $role->level <= $actorLevel);
    }

    /**
     * Only admins may impersonate, never themselves nor another admin.
     */
    public function impersonate(User $actor, User $target): bool
    {
        if ($actor->is($target)) {
            return false;
        }

        $isAdmin = fn (User $user): bool => RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($query) => $query->where('name', Role::Admin))
            ->exists();

        return $isAdmin($actor) && ! $isAdmin($target);
    }
}
