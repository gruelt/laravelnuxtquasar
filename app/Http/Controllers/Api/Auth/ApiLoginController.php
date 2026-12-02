<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\IssueAuthToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApiLoginController extends Controller
{
    public function __invoke(LoginRequest $request, IssueAuthToken $issueAuthToken): JsonResponse
    {
        $user = User::query()
            ->where('email', Str::lower(trim($request->string('email')->toString())))
            ->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return $issueAuthToken->handle($user, $request->string('device_name')->toString());
    }
}
