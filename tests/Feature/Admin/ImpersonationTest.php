<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

it('lets an admin impersonate a user and come back', function () {
    $admin = User::factory()->admin()->create(['name' => 'Ada Admin']);
    $target = User::factory()->create(['name' => 'Tom Target']);
    $adminToken = $admin->createToken('Browser')->plainTextToken;

    $impersonation = $this->withToken($adminToken)
        ->postJson(route('api.admin.users.impersonate', $target))
        ->assertOk()
        ->assertJsonPath('user.id', $target->id)
        ->assertJsonPath('user.impersonator.id', $admin->id)
        ->assertJsonPath('user.impersonator.name', 'Ada Admin');

    expect($admin->tokens()->count())->toBe(0)
        ->and(PersonalAccessToken::query()->sole()->impersonator_id)->toBe($admin->id);

    app('auth')->forgetGuards();

    $this->withToken($impersonation->json('token'))
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('data.id', $target->id)
        ->assertJsonPath('data.impersonator.id', $admin->id);

    app('auth')->forgetGuards();

    $back = $this->withToken($impersonation->json('token'))
        ->deleteJson(route('api.impersonate.leave'))
        ->assertOk()
        ->assertJsonPath('user.id', $admin->id)
        ->assertJsonPath('user.impersonator', null);

    expect($target->tokens()->count())->toBe(0)
        ->and($admin->tokens()->sole()->name)->toBe('Browser');

    app('auth')->forgetGuards();

    $this->withToken($back->json('token'))->getJson('/api/user')->assertOk()->assertJsonPath('data.id', $admin->id);
});

it('does not let an admin impersonate themselves or another admin', function () {
    $admin = User::factory()->admin()->create();
    Sanctum::actingAs($admin);

    $this->postJson(route('api.admin.users.impersonate', $admin))->assertForbidden();
    $this->postJson(route('api.admin.users.impersonate', User::factory()->admin()->create()))->assertForbidden();
});

it('does not let managers or plain users impersonate', function (User $actor) {
    Sanctum::actingAs($actor);

    $this->postJson(route('api.admin.users.impersonate', User::factory()->create()))->assertForbidden();
})->with([
    'manager' => fn (): User => User::factory()->manager()->create(),
    'plain user' => fn (): User => User::factory()->create(),
]);

it('refuses to leave an impersonation that was never started', function () {
    $user = User::factory()->create();

    $this->withToken($user->createToken('Browser')->plainTextToken)
        ->deleteJson(route('api.impersonate.leave'))
        ->assertForbidden();

    expect($user->tokens()->count())->toBe(1);
});

it('flags impersonable rows in the admin users list', function () {
    $admin = User::factory()->admin()->create(['name' => 'A Admin']);
    User::factory()->admin()->create(['name' => 'B Admin']);
    User::factory()->create(['name' => 'C User']);
    Sanctum::actingAs($admin);

    $this->getJson(route('api.admin.users.index'))
        ->assertOk()
        ->assertJsonPath('data.0.can_impersonate', false)
        ->assertJsonPath('data.1.can_impersonate', false)
        ->assertJsonPath('data.2.can_impersonate', true);
});

it('never flags rows as impersonable for managers', function () {
    Sanctum::actingAs(User::factory()->manager()->create(['name' => 'A Manager']));
    User::factory()->create(['name' => 'B User']);

    $this->getJson(route('api.admin.users.index'))->assertOk()->assertJsonPath('data.1.can_impersonate', false);
});
