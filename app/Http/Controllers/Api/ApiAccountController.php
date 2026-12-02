<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DeleteAccountRequest;
use App\Models\Role;
use App\Models\RoleUser;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ApiAccountController extends Controller
{
    /**
     * Delete the authenticated account, unless they are the last admin.
     *
     * @throws ValidationException
     */
    public function destroy(DeleteAccountRequest $request): Response
    {
        $user = $request->user();

        $adminRoleUsers = RoleUser::query()
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.name', Role::Admin);

        $isAdmin = (clone $adminRoleUsers)->where('role_user.user_id', $user->id)->exists();
        $hasOtherAdmin = (clone $adminRoleUsers)->where('role_user.user_id', '!=', $user->id)->exists();

        if ($isAdmin && ! $hasOtherAdmin) {
            throw ValidationException::withMessages(['password' => __('auth.last_admin')]);
        }

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }
}
