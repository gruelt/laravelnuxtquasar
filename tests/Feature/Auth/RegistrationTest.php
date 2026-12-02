<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

it('registers a user, returns a token and sends verification', function () {
    Notification::fake();

    $this->postJson('/api/auth/register', [
        'name' => 'John', 'email' => 'John@Example.com',
        'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'device_name' => 'test',
    ])->assertCreated()->assertJsonStructure(['token', 'user' => ['id']])
        ->assertJsonPath('user.email', 'john@example.com')
        ->assertJsonPath('user.roles', ['user']);

    Notification::assertSentTo(User::first(), VerifyEmail::class);
});

it('rejects a duplicate email regardless of case', function () {
    User::factory()->create(['email' => 'john@example.com']);

    $this->postJson('/api/auth/register', [
        'name' => 'John', 'email' => 'JOHN@example.com',
        'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'device_name' => 'test',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('requires a device name', function () {
    $this->postJson('/api/auth/register', [
        'name' => 'John', 'email' => 'john@example.com',
        'password' => 'Password123!', 'password_confirmation' => 'Password123!',
    ])->assertUnprocessable()->assertJsonValidationErrors('device_name');
});

it('throttles registration after six attempts per minute', function () {
    foreach (range(1, 6) as $i) {
        $this->postJson('/api/auth/register', ['name' => 'John', 'device_name' => 'test'])->assertUnprocessable();
    }

    $this->postJson('/api/auth/register', ['name' => 'John', 'device_name' => 'test'])->assertTooManyRequests();
});

it('rejects a non-string email with a validation error', function () {
    $this->postJson('/api/auth/register', [
        'name' => 'John', 'email' => ['x'],
        'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'device_name' => 'test',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});
