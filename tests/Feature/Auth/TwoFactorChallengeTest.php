<?php

use App\Actions\Auth\TwoFactorLoginChallenge;
use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

it('asks for a challenge when two factor is confirmed', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 't'])
        ->assertOk()
        ->assertJsonPath('two_factor', true)
        ->assertJsonStructure(['challenge_token'])
        ->assertJsonMissingPath('token');
});

it('does not ask for a challenge when two factor is pending confirmation', function () {
    $user = User::factory()->create(['two_factor_secret' => encrypt('SECRET'), 'two_factor_confirmed_at' => null]);

    $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 't'])
        ->assertJsonStructure(['token']);
});

it('issues a token for a valid totp code and refuses replay', function () {
    $user = User::factory()->withTwoFactor()->create();
    $challenge = app(TwoFactorLoginChallenge::class)->create($user, 't');
    $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret));

    $this->postJson('/api/auth/two-factor-challenge', ['code' => $code, 'challenge_token' => $challenge])
        ->assertOk()->assertJsonStructure(['token', 'user']);
    $this->postJson('/api/auth/two-factor-challenge', ['code' => $code, 'challenge_token' => $challenge])
        ->assertUnprocessable()->assertJsonValidationErrors('code');
});

it('accepts a recovery code once', function () {
    $user = User::factory()->withTwoFactor()->create();
    $recovery = $user->recoveryCodes()[0];
    $challenge = app(TwoFactorLoginChallenge::class)->create($user, 't');

    $this->postJson('/api/auth/two-factor-challenge', ['challenge_token' => $challenge, 'recovery_code' => $recovery])
        ->assertOk();

    expect($user->fresh()->recoveryCodes())->not->toContain($recovery);
});

it('rejects an unknown challenge token', function () {
    $this->postJson('/api/auth/two-factor-challenge', ['challenge_token' => 'nope', 'code' => '123456'])
        ->assertUnprocessable()->assertJsonValidationErrors('code');
});

it('requires a code or a recovery code', function () {
    $this->postJson('/api/auth/two-factor-challenge', ['challenge_token' => 'nope'])
        ->assertUnprocessable()->assertJsonValidationErrors(['code', 'recovery_code']);
});

it('invalidates the challenge after five wrong codes', function () {
    $user = User::factory()->withTwoFactor()->create();
    $challenge = app(TwoFactorLoginChallenge::class)->create($user, 't');

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/auth/two-factor-challenge', ['challenge_token' => $challenge, 'code' => '000000'])
            ->assertUnprocessable();
    }

    expect(app(TwoFactorLoginChallenge::class)->resolve($challenge))->toBeNull();
});

it('refuses a submission while the challenge is being processed', function () {
    $user = User::factory()->withTwoFactor()->create();
    $challengeService = app(TwoFactorLoginChallenge::class);
    $challenge = $challengeService->create($user, 't');
    $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret));

    $lock = $challengeService->lock($challenge);
    expect($lock->get())->toBeTrue();

    $this->postJson('/api/auth/two-factor-challenge', ['code' => $code, 'challenge_token' => $challenge])
        ->assertUnprocessable()->assertJsonValidationErrors('code');

    $lock->release();

    expect($challengeService->resolve($challenge))->not->toBeNull();
});

it('expires five minutes after creation even after a failure', function () {
    $user = User::factory()->withTwoFactor()->create();
    $challengeService = app(TwoFactorLoginChallenge::class);
    $challenge = $challengeService->create($user, 't');

    $this->travel(4)->minutes();
    $this->postJson('/api/auth/two-factor-challenge', ['challenge_token' => $challenge, 'code' => '000000'])
        ->assertUnprocessable();
    expect($challengeService->resolve($challenge))->not->toBeNull();

    $this->travel(2)->minutes();
    expect($challengeService->resolve($challenge))->toBeNull();
});
