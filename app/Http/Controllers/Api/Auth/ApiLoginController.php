<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\IssueAuthToken;
use App\Actions\Auth\TwoFactorLoginChallenge;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApiLoginController extends Controller
{
    public function __invoke(LoginRequest $request, IssueAuthToken $issueAuthToken, TwoFactorLoginChallenge $challenge): JsonResponse
    {
        $user = User::query()
            ->where('email', Str::lower(trim($request->string('email')->toString())))
            ->first();

        $passwordMatches = Hash::check(
            $request->string('password')->toString(),
            $user->password ?? $this->dummyHash(),
        );

        if (! $user || ! $passwordMatches) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $deviceName = $request->string('device_name')->toString();

        if ($user->two_factor_secret !== null && $user->two_factor_confirmed_at !== null) {
            return response()->json([
                'two_factor' => true,
                'challenge_token' => $challenge->create($user, $deviceName),
            ]);
        }

        return $issueAuthToken->handle($user, $deviceName);
    }

    /**
     * A hash verified when no user matches, so unknown emails cost as much as wrong passwords.
     */
    private function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make('dummy-password');
    }
}
