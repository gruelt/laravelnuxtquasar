<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\IssueAuthToken;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class ApiRegisterController extends Controller
{
    public function __invoke(Request $request, CreatesNewUsers $creator, IssueAuthToken $issueAuthToken): JsonResponse
    {
        $request->validate(['device_name' => ['required', 'string', 'max:255']]);

        $user = $creator->create($request->all());

        event(new Registered($user));

        return $issueAuthToken->handle($user, $request->string('device_name')->toString(), 201);
    }
}
