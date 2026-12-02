<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

it('reads and updates the two-factor required roles', function () {
    Sanctum::actingAs(User::factory()->admin()->withTwoFactor()->create());

    $this->getJson(route('api.admin.settings.show'))
        ->assertOk()
        ->assertExactJson(['two_factor_required_roles' => []]);

    $this->putJson(route('api.admin.settings.update'), ['two_factor_required_roles' => ['admin', 'manager']])
        ->assertOk()
        ->assertExactJson(['two_factor_required_roles' => ['admin', 'manager']]);

    $this->getJson(route('api.admin.settings.show'))
        ->assertOk()
        ->assertExactJson(['two_factor_required_roles' => ['admin', 'manager']]);
});

it('rejects unknown roles in settings', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->putJson(route('api.admin.settings.update'), ['two_factor_required_roles' => ['wizard']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('two_factor_required_roles.0');
});

it('denies managers the settings', function () {
    Sanctum::actingAs(User::factory()->manager()->create());

    $this->getJson(route('api.admin.settings.show'))->assertForbidden();
    $this->putJson(route('api.admin.settings.update'), ['two_factor_required_roles' => []])->assertForbidden();
});

it('rejects settings role names that differ only by case', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->putJson(route('api.admin.settings.update'), ['two_factor_required_roles' => ['Admin']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('two_factor_required_roles.0');
});
