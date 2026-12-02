<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Carbon;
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

        $expiresAt = now()->addMinutes(self::TTL_MINUTES);

        Cache::put($this->key($token), [
            'user_id' => $user->getKey(),
            'device_name' => $deviceName,
            'attempts' => 0,
            'expires_at' => $expiresAt->getTimestamp(),
        ], $expiresAt);

        return $token;
    }

    /**
     * @return array{user: User, device_name: string}|null
     */
    public function resolve(string $challengeToken): ?array
    {
        $challenge = Cache::get($this->key($challengeToken));

        if (! is_array($challenge) || $challenge['expires_at'] <= now()->getTimestamp()) {
            return null;
        }

        $user = User::query()->find($challenge['user_id']);

        if (! $user) {
            return null;
        }

        return ['user' => $user, 'device_name' => $challenge['device_name']];
    }

    /**
     * Lock serialising every check of one challenge, or null when it is already being processed.
     */
    public function lock(string $challengeToken): Lock
    {
        return Cache::lock('2fa-challenge-lock:'.$challengeToken, 10);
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

        if ($challenge['attempts'] >= self::MAX_ATTEMPTS || $challenge['expires_at'] <= now()->getTimestamp()) {
            $this->consume($challengeToken);

            return;
        }

        Cache::put($this->key($challengeToken), $challenge, Carbon::createFromTimestamp($challenge['expires_at']));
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
