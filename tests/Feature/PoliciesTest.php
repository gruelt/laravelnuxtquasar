<?php

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

it('lets admins do anything', function () {
    $admin = User::factory()->admin()->create();
    expect($admin->can('viewAny', Role::class))->toBeTrue()
        ->and($admin->can('update', Setting::class))->toBeTrue();
});

it('lets managers list users but not roles or settings', function () {
    $manager = User::factory()->manager()->create();
    expect($manager->can('viewAny', User::class))->toBeTrue()
        ->and($manager->can('viewAny', Role::class))->toBeFalse()
        ->and($manager->can('update', Setting::class))->toBeFalse();
});

it('denies plain users the admin area', function () {
    expect(User::factory()->create()->can('viewAny', User::class))->toBeFalse();
});

it('lets a manager promote a user to manager but not touch a peer manager or themselves', function () {
    $manager = User::factory()->manager()->create();
    expect($manager->can('updateRoles', [User::factory()->create(), ['user', 'manager']]))->toBeTrue()
        ->and($manager->can('updateRoles', [User::factory()->manager()->create(), ['user']]))->toBeFalse()
        ->and($manager->can('updateRoles', [$manager, ['user']]))->toBeFalse();
});

it('never lets a manager grant or remove a role above their level', function () {
    Role::factory()->create(['name' => 'owner', 'level' => 200]);
    $manager = User::factory()->manager()->create();
    expect($manager->can('updateRoles', [User::factory()->create(), ['owner']]))->toBeFalse()
        ->and($manager->can('updateRoles', [User::factory()->create(), ['unknown-role']]))->toBeFalse();
});

it('never lets a manager grant admin or touch an admin', function () {
    $manager = User::factory()->manager()->create();
    expect($manager->can('updateRoles', [User::factory()->create(), ['admin']]))->toBeFalse()
        ->and($manager->can('updateRoles', [User::factory()->admin()->create(), ['user']]))->toBeFalse();
});

it('denies plain users role updates', function () {
    expect(User::factory()->create()->can('updateRoles', [User::factory()->create(), ['user']]))->toBeFalse();
});
