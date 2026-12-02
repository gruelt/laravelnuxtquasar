<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('persists preferences', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->putJson(route('api.preferences.update'), ['theme_mode' => 'dark', 'locale' => 'fr'])
        ->assertOk()->assertJsonPath('data.theme_mode', 'dark');

    expect($user->fresh())->theme_mode->toBe('dark')->locale->toBe('fr');
});

it('rejects an invalid theme mode', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->putJson(route('api.preferences.update'), ['theme_mode' => 'pink'])
        ->assertUnprocessable()->assertJsonValidationErrors('theme_mode');
});
