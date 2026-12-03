<?php

namespace App\Http\Controllers\Api;

use App\Actions\Auth\IssueAuthToken;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class ApiImpersonationController extends Controller
{
    /**
     * Swap the admin's current token for a token of the target user that remembers the admin.
     */
    public function store(Request $request, User $user, IssueAuthToken $issuer): JsonResponse
    {
        Gate::authorize('impersonate', $user);

        $admin = $request->user();
        $currentToken = $admin->currentAccessToken();

        Log::info('Impersonation started.', ['impersonator_id' => $admin->id, 'user_id' => $user->id]);

        $currentToken->delete();

        return $issuer->handle($user, $currentToken->name, impersonator: $admin);
    }

    /**
     * Revoke the impersonation token and give the admin a token of their own back.
     */
    public function destroy(Request $request, IssueAuthToken $issuer): JsonResponse
    {
        $user = $request->user();
        $impersonator = Impersonation::impersonatorOf($user);

        abort_if($impersonator === null, 403, __('auth.not_impersonating'));

        $currentToken = $user->currentAccessToken();

        Log::info('Impersonation stopped.', ['impersonator_id' => $impersonator->id, 'user_id' => $user->id]);

        $currentToken->delete();

        return $issuer->handle($impersonator, $currentToken->name);
    }
}
