<?php

use App\Models\Setting;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => Setting::setValue(Setting::TwoFactorRequiredRoles, ['manager']));

it('blocks forced users without 2fa from protected routes', function () {
    Sanctum::actingAs(User::factory()->manager()->create());
    $this->getJson('/api/user/tokens')->assertForbidden()
        ->assertJsonPath('code', 'two_factor_required')
        ->assertJsonPath('message', __('auth.two_factor_required'));
});

it('still lets forced users reach what they need to comply', function () {
    $user = User::factory()->manager()->create();
    $token = $user->createToken('t')->plainTextToken;
    $this->withToken($token)->getJson('/api/user')->assertOk();
    $this->withToken($token)->postJson('/api/user/two-factor', ['password' => 'password'])->assertOk();
    $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();
});

it('lets unforced roles through', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/user/tokens')->assertOk();
});

it('refuses to disable 2fa for a forced role', function () {
    Sanctum::actingAs(User::factory()->manager()->withTwoFactor()->create());
    $this->deleteJson('/api/user/two-factor', ['password' => 'password'])->assertForbidden();
});
