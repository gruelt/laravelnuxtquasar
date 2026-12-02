<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

it('lets a manager list and search users', function () {
    Sanctum::actingAs(User::factory()->manager()->create());
    User::factory()->create(['name' => 'John Doe', 'email' => 'jd@example.com']);
    User::factory()->create(['name' => 'Jane Roe', 'email' => 'jr@example.com']);

    $this->getJson(route('api.admin.users.index', ['search' => 'john']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'John Doe')
        ->assertJsonPath('meta.total', 1);
});

it('searches by email and escapes wildcards', function () {
    Sanctum::actingAs(User::factory()->manager()->create());
    User::factory()->create(['name' => 'Alpha', 'email' => 'alpha@example.com']);

    $this->getJson(route('api.admin.users.index', ['search' => 'alpha@']))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('api.admin.users.index', ['search' => '%']))->assertOk()->assertJsonCount(0, 'data');
});

it('filters users by role', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    User::factory()->manager()->create(['name' => 'Mia Manager']);
    User::factory()->create(['name' => 'Plain Person']);

    $this->getJson(route('api.admin.users.index', ['role' => 'manager']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Mia Manager');
});

it('paginates users and validates per_page', function () {
    Sanctum::actingAs(User::factory()->manager()->create());
    User::factory()->count(20)->create();

    $this->getJson(route('api.admin.users.index'))->assertOk()->assertJsonCount(15, 'data')->assertJsonPath('meta.per_page', 15);
    $this->getJson(route('api.admin.users.index', ['per_page' => 101]))->assertUnprocessable()->assertJsonValidationErrors('per_page');
});

it('denies plain users the user list', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson(route('api.admin.users.index'))->assertForbidden();
});

it('lets a manager promote a user to manager', function () {
    Sanctum::actingAs(User::factory()->manager()->create());
    $target = User::factory()->create();

    $this->putJson(route('api.admin.users.roles.update', $target), ['roles' => ['user', 'manager']])
        ->assertOk()
        ->assertJsonPath('data.roles', ['user', 'manager']);
});

it('forbids a manager from granting admin', function () {
    Sanctum::actingAs(User::factory()->manager()->create());

    $this->putJson(route('api.admin.users.roles.update', User::factory()->create()), ['roles' => ['admin']])
        ->assertForbidden();
});

it('lets a manager change their own roles from manager to user', function () {
    $manager = User::factory()->manager()->create();
    Sanctum::actingAs($manager);

    $this->putJson(route('api.admin.users.roles.update', $manager), ['roles' => ['user']])
        ->assertOk()
        ->assertJsonPath('data.roles', ['user']);
});

it('lets an admin grant admin', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $target = User::factory()->create();

    $this->putJson(route('api.admin.users.roles.update', $target), ['roles' => ['user', 'admin']])
        ->assertOk();

    expect($target->roles()->pluck('name')->all())->toContain('admin');
});

it('refuses to remove admin from the sole admin', function () {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $this->putJson(route('api.admin.users.roles.update', $admin), ['roles' => ['user']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('roles');

    expect($admin->roles()->pluck('name')->all())->toContain('admin');
});

it('lets an admin remove admin from another admin when two exist', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $other = User::factory()->admin()->create();

    $this->putJson(route('api.admin.users.roles.update', $other), ['roles' => ['user']])
        ->assertOk()
        ->assertJsonPath('data.roles', ['user']);
});

it('rejects unknown role names', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->putJson(route('api.admin.users.roles.update', User::factory()->create()), ['roles' => ['wizard']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('roles.0');
});

it('requires at least one role', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->putJson(route('api.admin.users.roles.update', User::factory()->create()), ['roles' => []])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('roles');
});

it('rejects role names that differ only by case', function (string $name) {
    Sanctum::actingAs(User::factory()->manager()->create());
    $target = User::factory()->create();

    $this->putJson(route('api.admin.users.roles.update', $target), ['roles' => [$name]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('roles.0');

    expect($target->roles()->pluck('name')->all())->not->toContain('admin');
})->with(['Admin', 'ADMIN']);
