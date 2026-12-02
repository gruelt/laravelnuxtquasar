<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

it('updates the profile name', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->putJson('/api/user/profile', ['name' => 'New Name', 'email' => $user->email])
        ->assertOk()->assertJsonPath('data.name', 'New Name');
});

it('lower-cases a changed email, unverifies it and sends verification', function () {
    Notification::fake();
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->putJson('/api/user/profile', ['name' => $user->name, 'email' => ' New@Example.com '])->assertOk();

    $user->refresh();
    expect($user->email)->toBe('new@example.com')->and($user->email_verified_at)->toBeNull();
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('blocks unverified users from updating the profile', function () {
    Sanctum::actingAs(User::factory()->unverified()->create());

    $this->putJson('/api/user/profile', ['name' => 'X', 'email' => 'x@example.com'])
        ->assertForbidden()->assertJsonPath('code', 'email_not_verified');
});

it('rejects a non-string email with a validation error', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->putJson('/api/user/profile', ['name' => 'Name', 'email' => ['x']])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
});
