<?php

use App\Models\User;

it('lists the user tokens and flags the current one', function () {
    $user = User::factory()->create();
    $current = $user->createToken('laptop')->plainTextToken;
    $user->createToken('phone');
    $this->withToken($current)->getJson('/api/user/tokens')->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['name' => 'laptop', 'is_current' => true]);
});

it('revokes another device but not someone else token', function () {
    $user = User::factory()->create();
    $current = $user->createToken('laptop')->plainTextToken;
    $phone = $user->createToken('phone')->accessToken;
    $foreign = User::factory()->create()->createToken('x')->accessToken;
    $this->withToken($current)->deleteJson("/api/user/tokens/{$phone->id}")->assertNoContent();
    $this->withToken($current)->deleteJson("/api/user/tokens/{$foreign->id}")->assertNotFound();
});

it('refuses to revoke the current token', function () {
    $user = User::factory()->create();
    $current = $user->createToken('laptop');

    $this->withToken($current->plainTextToken)->deleteJson("/api/user/tokens/{$current->accessToken->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('token');

    expect($user->tokens()->count())->toBe(1);
});

it('returns 404 for a non-numeric token id', function () {
    $user = User::factory()->create();
    $current = $user->createToken('laptop')->plainTextToken;

    $this->withToken($current)->deleteJson('/api/user/tokens/abc')->assertNotFound();
});
