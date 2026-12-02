<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\IssueAuthToken;
use App\Actions\Auth\TwoFactorLoginChallenge;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorChallengeRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

class ApiTwoFactorChallengeController extends Controller
{
    public function __invoke(
        TwoFactorChallengeRequest $request,
        TwoFactorLoginChallenge $challenge,
        TwoFactorAuthenticationProvider $provider,
        IssueAuthToken $issueAuthToken,
    ): JsonResponse {
        $challengeToken = $request->string('challenge_token')->toString();
        $lock = $challenge->lock($challengeToken);

        if (! $lock->get()) {
            throw ValidationException::withMessages(['code' => __('auth.two_factor_failed')]);
        }

        try {
            $resolved = $challenge->resolve($challengeToken);

            if ($resolved === null || ! $this->codeIsValid($request, $resolved['user'], $provider)) {
                $challenge->recordFailure($challengeToken);

                throw ValidationException::withMessages(['code' => __('auth.two_factor_failed')]);
            }

            $challenge->consume($challengeToken);
        } finally {
            $lock->release();
        }

        return $issueAuthToken->handle($resolved['user'], $resolved['device_name']);
    }

    private function codeIsValid(
        TwoFactorChallengeRequest $request,
        User $user,
        TwoFactorAuthenticationProvider $provider,
    ): bool {
        if ($user->two_factor_secret === null || $user->two_factor_confirmed_at === null) {
            return false;
        }

        $recoveryCode = $request->string('recovery_code')->toString();

        if ($recoveryCode !== '') {
            if (! in_array($recoveryCode, $user->recoveryCodes(), true)) {
                return false;
            }

            $user->replaceRecoveryCode($recoveryCode);

            return true;
        }

        return $provider->verify(decrypt($user->two_factor_secret), $request->string('code')->toString());
    }
}
