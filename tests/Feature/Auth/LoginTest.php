<?php

use App\Models\User;

it('logs in with a case-insensitive email', function () {
    User::factory()->create(['email' => 'john@example.com']);

    $this->postJson('/api/auth/login', ['email' => 'JOHN@example.com', 'password' => 'password', 'device_name' => 'test'])
        ->assertOk()->assertJsonStructure(['token', 'user']);
});

it('rejects bad credentials with a validation error on email', function () {
    User::factory()->create(['email' => 'john@example.com']);

    $this->postJson('/api/auth/login', ['email' => 'john@example.com', 'password' => 'wrong', 'device_name' => 't'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('requires a device name', function () {
    $this->postJson('/api/auth/login', ['email' => 'john@example.com', 'password' => 'password'])
        ->assertUnprocessable()->assertJsonValidationErrors('device_name');
});

it('throttles after five failed attempts', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/auth/login', ['email' => 'x@example.com', 'password' => 'bad', 'device_name' => 't']);
    }

    $this->postJson('/api/auth/login', ['email' => 'x@example.com', 'password' => 'bad', 'device_name' => 't'])
        ->assertTooManyRequests();
});

it('rejects a non-string email with a validation error', function () {
    $this->postJson('/api/auth/login', ['email' => ['x'], 'password' => 'password', 'device_name' => 't'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('revokes only the current token on logout and others on logout-others', function () {
    $user = User::factory()->create();
    $current = $user->createToken('a')->plainTextToken;
    $user->createToken('b');

    $this->withToken($current)->postJson('/api/auth/logout-others')->assertNoContent();
    expect($user->tokens()->count())->toBe(1);

    $this->withToken($current)->postJson('/api/auth/logout')->assertNoContent();
    expect($user->tokens()->count())->toBe(0);
});

it('lets an unverified user log out', function () {
    $user = User::factory()->unverified()->create();
    $token = $user->createToken('a')->plainTextToken;

    $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();
});

it('returns the same error for an unknown email as for a wrong password', function () {
    User::factory()->create(['email' => 'john@example.com']);

    $wrongPassword = $this->postJson('/api/auth/login', ['email' => 'john@example.com', 'password' => 'wrong', 'device_name' => 't']);
    $unknownEmail = $this->postJson('/api/auth/login', ['email' => 'nobody@example.com', 'password' => 'wrong', 'device_name' => 't']);

    $unknownEmail->assertUnprocessable()->assertJsonValidationErrors('email');
    expect($unknownEmail->json('errors.email'))->toBe($wrongPassword->json('errors.email'));
});
