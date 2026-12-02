<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ApiPasswordResetController extends Controller
{
    /**
     * Send a reset link. The response never reveals whether the account exists.
     */
    public function sendLink(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink(['email' => Str::lower(trim($request->string('email')->toString()))]);

        return response()->json(['message' => __('passwords.sent')]);
    }

    /**
     * Reset the password using a broker token and revoke all API tokens.
     *
     * @throws ValidationException
     */
    public function reset(Request $request, ResetsUserPasswords $resetter): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
        ]);

        $credentials = [
            'email' => Str::lower(trim($request->string('email')->toString())),
            'token' => $request->string('token')->toString(),
            'password' => $request->input('password'),
            'password_confirmation' => $request->input('password_confirmation'),
        ];

        $status = Password::reset($credentials, function (User $user) use ($resetter, $request): void {
            $resetter->reset($user, $request->all());

            $user->tokens()->delete();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        return response()->json(['message' => __($status)]);
    }
}
