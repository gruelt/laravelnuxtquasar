<?php

namespace App\Support;

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LastAdminGuard
{
    /**
     * Whether the user holds admin and no other user does.
     */
    public function wouldRemoveLastAdmin(User $user): bool
    {
        $isAdmin = $this->adminRoleUsers()->where('role_user.user_id', $user->id)->exists();

        return $isAdmin && ! $this->adminRoleUsers()->where('role_user.user_id', '!=', $user->id)->exists();
    }

    /**
     * Run the callback in a transaction that locks the admin assignments, refusing to remove the last admin.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     *
     * @throws ValidationException
     */
    public function run(User $user, Closure $callback, string $field = 'password'): mixed
    {
        return DB::transaction(function () use ($user, $callback, $field) {
            $this->adminRoleUsers()->lockForUpdate()->pluck('role_user.id');

            if ($this->wouldRemoveLastAdmin($user)) {
                throw ValidationException::withMessages([$field => __('auth.last_admin')]);
            }

            return $callback();
        });
    }

    /**
     * @return Builder<RoleUser>
     */
    protected function adminRoleUsers(): Builder
    {
        return RoleUser::query()
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.name', Role::Admin);
    }
}
