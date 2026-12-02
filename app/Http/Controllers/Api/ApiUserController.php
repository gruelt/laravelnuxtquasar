<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexUsersRequest;
use App\Http\Requests\Admin\UpdateUserRolesRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\Role;
use App\Models\User;
use App\Support\LastAdminGuard;
use App\Support\RoleHierarchy;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ApiUserController extends Controller
{
    /**
     * List users, optionally filtered by search term and role, with the roles the actor may assign.
     */
    public function index(IndexUsersRequest $request, RoleHierarchy $hierarchy): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $search = $request->validated('search');
        $role = $request->validated('role');

        $users = User::query()
            ->with('roles')
            ->when($search, function ($query, string $search): void {
                $term = '%'.addcslashes($search, '\\%_').'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', $term)->orWhere('email', 'like', $term);
                });
            })
            ->when($role, fn ($query, string $role) => $query->whereHas('roles', fn ($query) => $query->where('name', $role)))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate((int) ($request->validated('per_page') ?? 15));

        $actorLevel = $hierarchy->actorLevel($request->user());

        return AdminUserResource::collectionForActorLevel($users, $actorLevel)
            ->additional(['meta' => ['assignable_roles' => $hierarchy->assignableRoleNames($actorLevel)]]);
    }

    /**
     * Replace the roles of a user.
     */
    public function updateRoles(UpdateUserRolesRequest $request, User $user, LastAdminGuard $guard, RoleHierarchy $hierarchy): AdminUserResource
    {
        /** @var list<string> $requestedNames */
        $requestedNames = $request->validated('roles');

        $roles = Role::query()->whereIn('name', $requestedNames)->get();
        $roleNames = $roles->pluck('name')->all();
        $roleIds = $roles->pluck('id')->all();

        Gate::authorize('updateRoles', [$user, $roleNames]);

        $removesAdmin = $user->roles()->where('name', Role::Admin)->exists()
            && ! in_array(Role::Admin, $roleNames, true);

        if ($removesAdmin) {
            $guard->run($user, fn () => $user->roles()->sync($roleIds), 'roles');
        } else {
            $user->roles()->sync($roleIds);
        }

        return (new AdminUserResource($user->fresh()->load('roles')))
            ->forActorLevel($hierarchy->actorLevel($request->user()));
    }
}
