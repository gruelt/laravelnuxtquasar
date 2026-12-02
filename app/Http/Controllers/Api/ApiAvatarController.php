<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAvatarRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ApiAvatarController extends Controller
{
    /**
     * Store a new avatar, deleting the previous file.
     */
    public function store(StoreAvatarRequest $request): UserResource
    {
        $user = $request->user();
        $previousPath = $user->avatar_path;

        $user->forceFill(['avatar_path' => $request->file('avatar')->store('avatars', 'public')])->save();

        if ($previousPath) {
            Storage::disk('public')->delete($previousPath);
        }

        return new UserResource($user->load('roles'));
    }

    /**
     * Remove the avatar file and clear the column.
     */
    public function destroy(Request $request): UserResource
    {
        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->forceFill(['avatar_path' => null])->save();

        return new UserResource($user->load('roles'));
    }
}
