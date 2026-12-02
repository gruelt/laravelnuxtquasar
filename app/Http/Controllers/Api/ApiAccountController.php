<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DeleteAccountRequest;
use App\Support\LastAdminGuard;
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
    public function destroy(DeleteAccountRequest $request, LastAdminGuard $guard): Response
    {
        $user = $request->user();

        $avatarPath = $user->avatar_path;

        $guard->run($user, function () use ($user): void {
            $user->tokens()->delete();
            $user->delete();
        });

        if ($avatarPath) {
            Storage::disk('public')->delete($avatarPath);
        }

        return response()->noContent();
    }
}
