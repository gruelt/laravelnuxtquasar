<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class TwoFactorLoginChallenge
{
    private const MAX_ATTEMPTS = 5;

    private const TTL_MINUTES = 5;

    /**
     * Store a short-lived, single-use challenge for the user and return its token.
     */
    public function create(User $user, string $deviceName): string
    {
        $token = Str::random(64);

        Cache::put($this->key($token), [
            'user_id' => $user->getKey(),
            'device_name' => $deviceName,
            'attempts' => 0,
        ], now()->addMinutes(self::TTL_MINUTES));

        return $token;
    }

    /**
     * @return array{user: User, device_name: string}|null
     */
    public function resolve(string $challengeToken): ?array
    {
        $challenge = Cache::get($this->key($challengeToken));

        if (! is_array($challenge)) {
            return null;
        }

        $user = User::query()->find($challenge['user_id']);

        if (! $user) {
            return null;
        }

        return ['user' => $user, 'device_name' => $challenge['device_name']];
    }

    /**
     * Count a failed attempt, discarding the challenge once the limit is reached.
     */
    public function recordFailure(string $challengeToken): void
    {
        $challenge = Cache::get($this->key($challengeToken));

        if (! is_array($challenge)) {
            return;
        }

        $challenge['attempts']++;

        if ($challenge['attempts'] >= self::MAX_ATTEMPTS) {
            $this->consume($challengeToken);

            return;
        }

        Cache::put($this->key($challengeToken), $challenge, now()->addMinutes(self::TTL_MINUTES));
    }

    public function consume(string $challengeToken): void
    {
        Cache::forget($this->key($challengeToken));
    }

    private function key(string $challengeToken): string
    {
        return '2fa-challenge:'.$challengeToken;
    }
}
