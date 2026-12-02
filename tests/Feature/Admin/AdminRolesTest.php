<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

it('lists roles with user counts for admins', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    User::factory()->count(2)->create();

    $response = $this->getJson(route('api.admin.roles.index'))
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure(['data' => [['id', 'name', 'description', 'active', 'level', 'users_count']]])
        ->assertJsonPath('data.0.name', 'user')
        ->assertJsonPath('data.2.name', 'admin');

    expect($response->json('data.0.users_count'))->toBeInt();
});

it('denies managers the roles list', function () {
    Sanctum::actingAs(User::factory()->manager()->create());

    $this->getJson(route('api.admin.roles.index'))->assertForbidden();
});
