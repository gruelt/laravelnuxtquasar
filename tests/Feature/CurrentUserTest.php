<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

it('returns the current user resource', function () {
    $user = User::factory()->manager()->create();
    Sanctum::actingAs($user);
    $this->getJson('/api/user')->assertOk()
        ->assertJsonPath('data.roles', ['manager'])
        ->assertJsonPath('data.can.manage_users', true)
        ->assertJsonPath('data.can.manage_settings', false)
        ->assertJsonPath('data.two_factor_required', false);
});

it('flags two factor as required when the role is forced', function () {
    Setting::setValue(Setting::TwoFactorRequiredRoles, ['manager']);
    Sanctum::actingAs(User::factory()->manager()->create());
    $this->getJson('/api/user')->assertJsonPath('data.two_factor_required', true);
});

it('translates validation messages from accept-language', function () {
    $this->withHeaders(['Accept-Language' => 'fr'])->postJson('/api/auth/forgot-password', [])
        ->assertJsonValidationErrors('email')
        ->assertJsonPath('errors.email.0', fn ($m) => str_contains($m, 'obligatoire'));
})->skip(fn () => ! Route::has('password.email'), 'route added in Task 7');
