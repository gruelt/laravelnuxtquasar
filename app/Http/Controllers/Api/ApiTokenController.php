<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TokenResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class ApiTokenController extends Controller
{
    /**
     * List the personal access tokens of the user, most recently used first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $tokens = $request->user()->tokens()->orderByDesc('last_used_at')->get();

        return TokenResource::collection($tokens);
    }

    /**
     * Revoke one of the user's tokens, except the one used for the current request.
     *
     * @throws ValidationException
     */
    public function destroy(Request $request, int $tokenId): Response
    {
        $token = $request->user()->tokens()->whereKey($tokenId)->firstOrFail();

        if ($token->getKey() === $request->user()->currentAccessToken()->getKey()) {
            throw ValidationException::withMessages(['token' => __('auth.current_token')]);
        }

        $token->delete();

        return response()->noContent();
    }
}
