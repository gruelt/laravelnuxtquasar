<?php

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleSeeder;

it('seeds the three roles with their levels', function () {
    $this->seed(RoleSeeder::class);

    expect(Role::pluck('level', 'name')->all())->toBe(['user' => 10, 'manager' => 50, 'admin' => 100]);
});

it('stores and reads settings as json', function () {
    Setting::setValue(Setting::TwoFactorRequiredRoles, ['admin']);

    expect(Setting::getValue(Setting::TwoFactorRequiredRoles))->toBe(['admin'])
        ->and(Setting::getValue('missing', 'fallback'))->toBe('fallback');
});

it('drops the cached setting when the row is updated or deleted directly', function () {
    Setting::setValue(Setting::TwoFactorRequiredRoles, ['admin']);
    expect(Setting::getValue(Setting::TwoFactorRequiredRoles))->toBe(['admin']);

    Setting::query()->where('key', Setting::TwoFactorRequiredRoles)->first()->update(['value' => ['manager']]);
    expect(Setting::getValue(Setting::TwoFactorRequiredRoles))->toBe(['manager']);

    Setting::query()->where('key', Setting::TwoFactorRequiredRoles)->first()->delete();
    expect(Setting::getValue(Setting::TwoFactorRequiredRoles, 'none'))->toBe('none');
});

it('gives factory admins the admin role', function () {
    expect(User::factory()->admin()->create()->roles->pluck('name')->all())->toBe(['admin']);
});

it('marks factory two factor users as confirmed', function () {
    expect(User::factory()->withTwoFactor()->create()->two_factor_confirmed_at)->not->toBeNull();
});

it('defaults the profile columns on users', function () {
    $user = User::factory()->create()->refresh();

    expect($user->theme_mode)->toBe('system')
        ->and($user->theme_accent)->toBe('indigo')
        ->and($user->locale)->toBe('en')
        ->and($user->avatar_path)->toBeNull();
});
