<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\TwoFactorRequirement;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorIsEnabledWhenRequired
{
    /**
     * Reject requests from users who must, but have not yet, enabled two-factor authentication.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User
            && $user->two_factor_confirmed_at === null
            && TwoFactorRequirement::appliesTo($user)) {
            return response()->json([
                'message' => 'Two-factor authentication is required for your role.',
                'code' => 'two_factor_required',
            ], 403);
        }

        return $next($request);
    }
}
