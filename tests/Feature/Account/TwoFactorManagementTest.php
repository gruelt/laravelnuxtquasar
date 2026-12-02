<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PragmaRX\Google2FA\Google2FA;

function currentOtpFor(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
}

it('rejects enabling with a wrong password', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/user/two-factor', ['password' => 'nope'])
        ->assertUnprocessable()->assertJsonValidationErrors('password');
});

it('starts the setup and returns the secret and qr code', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $this->postJson('/api/user/two-factor', ['password' => 'password'])
        ->assertOk()->assertJsonStructure(['secret', 'qr_svg']);
    expect($this->postJson('/api/user/two-factor', ['password' => 'password'])->json('qr_svg'))->toStartWith('<svg');
    expect($user->fresh()->two_factor_confirmed_at)->toBeNull();
});

it('refuses to restart setup when 2fa is already confirmed', function () {
    Sanctum::actingAs(User::factory()->withTwoFactor()->create());
    $this->postJson('/api/user/two-factor', ['password' => 'password'])
        ->assertUnprocessable()->assertJsonValidationErrors('two_factor');
});

it('confirms with a valid code and returns recovery codes', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $this->postJson('/api/user/two-factor', ['password' => 'password'])->assertOk();
    $this->postJson('/api/user/two-factor/confirm', ['code' => currentOtpFor($user)])
        ->assertOk()->assertJsonCount(8, 'recovery_codes');
    expect($user->fresh()->two_factor_confirmed_at)->not->toBeNull();
});

it('rejects an invalid confirmation code', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $this->postJson('/api/user/two-factor', ['password' => 'password'])->assertOk();
    $this->postJson('/api/user/two-factor/confirm', ['code' => '000000'])
        ->assertUnprocessable()->assertJsonValidationErrors('code');
});

it('rejects confirmation when no setup is pending', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/user/two-factor/confirm', ['code' => '123456'])
        ->assertUnprocessable()->assertJsonValidationErrors('code');
});

it('shows recovery codes only with the password', function () {
    Sanctum::actingAs(User::factory()->withTwoFactor()->create());
    $this->postJson('/api/user/two-factor/recovery-codes/show', ['password' => 'nope'])
        ->assertUnprocessable()->assertJsonValidationErrors('password');
    $this->postJson('/api/user/two-factor/recovery-codes/show', ['password' => 'password'])
        ->assertOk()->assertJsonCount(8, 'recovery_codes');
});

it('refuses to show recovery codes when 2fa is not enabled', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/user/two-factor/recovery-codes/show', ['password' => 'password'])
        ->assertUnprocessable()->assertJsonValidationErrors('two_factor');
});

it('regenerates recovery codes', function () {
    $user = User::factory()->withTwoFactor()->create();
    Sanctum::actingAs($user);
    $before = $user->recoveryCodes();
    $after = $this->postJson('/api/user/two-factor/recovery-codes', ['password' => 'password'])
        ->assertOk()->assertJsonCount(8, 'recovery_codes')->json('recovery_codes');
    expect($after)->not->toBe($before);
});

it('disables 2fa', function () {
    $user = User::factory()->withTwoFactor()->create();
    Sanctum::actingAs($user);
    $this->deleteJson('/api/user/two-factor', ['password' => 'nope'])->assertUnprocessable();
    $this->deleteJson('/api/user/two-factor', ['password' => 'password'])->assertNoContent();
    expect($user->fresh()->two_factor_secret)->toBeNull();
});

it('throttles password attempts when disabling two factor', function () {
    Sanctum::actingAs(User::factory()->withTwoFactor()->create());

    foreach (range(1, 6) as $i) {
        $this->deleteJson('/api/user/two-factor', ['password' => 'wrong'])->assertUnprocessable();
    }

    $this->deleteJson('/api/user/two-factor', ['password' => 'wrong'])->assertTooManyRequests();
});
