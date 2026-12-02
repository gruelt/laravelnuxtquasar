<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\TwoFactorRequirement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;

class ApiTwoFactorController extends Controller
{
    /**
     * Start (or restart) the setup and return the secret and QR code.
     */
    public function enable(Request $request, EnableTwoFactorAuthentication $enable): JsonResponse
    {
        $user = $this->confirmedPassword($request);

        $this->ensureNotConfirmed($user, true);

        $enable($user, true);
        $user->refresh();

        return response()->json([
            'secret' => decrypt($user->two_factor_secret),
            'qr_svg' => $user->twoFactorQrCodeSvg(),
        ]);
    }

    /**
     * Confirm the pending setup with a TOTP code.
     */
    public function confirm(Request $request, ConfirmTwoFactorAuthentication $confirm): JsonResponse
    {
        $request->validate(['code' => ['required', 'string']]);

        $user = $request->user();

        if ($user->two_factor_secret === null || $user->two_factor_confirmed_at !== null) {
            throw ValidationException::withMessages(['code' => __('auth.two_factor_no_pending_setup')]);
        }

        $confirm($user, $request->string('code')->toString());

        return response()->json(['recovery_codes' => $user->fresh()->recoveryCodes()]);
    }

    /**
     * Show the current recovery codes.
     */
    public function showRecoveryCodes(Request $request): JsonResponse
    {
        $user = $this->confirmedPassword($request);

        $this->ensureNotConfirmed($user, false);

        return response()->json(['recovery_codes' => $user->recoveryCodes()]);
    }

    /**
     * Replace the recovery codes with a fresh set.
     */
    public function regenerateRecoveryCodes(Request $request, GenerateNewRecoveryCodes $generate): JsonResponse
    {
        $user = $this->confirmedPassword($request);

        $this->ensureNotConfirmed($user, false);

        $generate($user);

        return response()->json(['recovery_codes' => $user->fresh()->recoveryCodes()]);
    }

    /**
     * Disable two-factor authentication unless a role forces it.
     */
    public function disable(Request $request, DisableTwoFactorAuthentication $disable): JsonResponse|Response
    {
        $user = $this->confirmedPassword($request);

        if (TwoFactorRequirement::appliesTo($user)) {
            return response()->json([
                'message' => __('auth.two_factor_required'),
                'code' => 'two_factor_required',
            ], 403);
        }

        $disable($user);

        return response()->noContent();
    }

    /**
     * Validate the password and return the authenticated user.
     */
    private function confirmedPassword(Request $request): User
    {
        $request->validate(['password' => ['required', 'current_password:sanctum']]);

        return $request->user();
    }

    /**
     * Guard on the confirmed state: $mustBeUnconfirmed true rejects confirmed users, false rejects unconfirmed ones.
     */
    private function ensureNotConfirmed(User $user, bool $mustBeUnconfirmed): void
    {
        $isConfirmed = $user->two_factor_secret !== null && $user->two_factor_confirmed_at !== null;

        if ($isConfirmed === $mustBeUnconfirmed) {
            throw ValidationException::withMessages([
                'two_factor' => __($mustBeUnconfirmed ? 'auth.two_factor_already_enabled' : 'auth.two_factor_not_enabled'),
            ]);
        }
    }
}
