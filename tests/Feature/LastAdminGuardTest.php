<?php

use App\Models\User;
use App\Support\LastAdminGuard;
use Illuminate\Validation\ValidationException;

it('throws when the user is the sole admin', function () {
    $admin = User::factory()->admin()->create();

    expect(fn () => app(LastAdminGuard::class)->run($admin, fn () => 'ran'))->toThrow(ValidationException::class);
});

it('runs the callback when another admin exists', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();

    expect(app(LastAdminGuard::class)->run($admin, fn () => 'ran'))->toBe('ran');
});

it('runs the callback for a non-admin', function () {
    User::factory()->admin()->create();

    expect(app(LastAdminGuard::class)->run(User::factory()->create(), fn () => 'ran'))->toBe('ran');
});
