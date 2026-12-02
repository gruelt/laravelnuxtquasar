<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class ApiEmailVerificationController extends Controller
{
    /**
     * Verify the authenticated user's email from the signed link parameters.
     */
    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => ['required'],
            'hash' => ['required', 'string'],
            'expires' => ['required'],
            'signature' => ['required', 'string'],
        ]);

        $user = $request->user();

        // Signed routes are generated relative and with ksorted parameters, so the query order must match.
        $signedUrl = route('api.verification.verify', [
            'expires' => $data['expires'],
            'hash' => $data['hash'],
            'id' => $data['id'],
            'signature' => $data['signature'],
        ], absolute: false);

        $isValid = URL::hasValidSignature(Request::create($signedUrl), absolute: false)
            && (string) $user->getKey() === (string) $data['id']
            && hash_equals(sha1($user->getEmailForVerification()), (string) $data['hash']);

        if (! $isValid) {
            return response()->json([
                'message' => __('auth.verification_invalid'),
                'code' => 'forbidden',
            ], 403);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return response()->json([
            'message' => __('auth.email_verified'),
            'user' => (new UserResource($user->load('roles')))->resolve($request),
        ]);
    }

    /**
     * Send a fresh verification link to the authenticated user.
     */
    public function resend(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => __('auth.email_already_verified')]);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => __('auth.verification_link_sent')], 202);
    }
}
