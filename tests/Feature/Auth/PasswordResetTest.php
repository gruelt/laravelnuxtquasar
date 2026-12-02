<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('mails a reset link pointing to the frontend', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $url = $notification->toMail($user)->actionUrl;

        return str_starts_with($url, 'http://localhost:3000/reset-password/') && str_contains($url, 'email=');
    });
});

it('normalizes the email before sending the link', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'jane@example.com']);

    $this->postJson('/api/auth/forgot-password', ['email' => '  Jane@Example.com '])->assertOk();

    Notification::assertSentTo($user, ResetPassword::class);
});

it('answers the same for unknown emails', function () {
    Notification::fake();

    $this->postJson('/api/auth/forgot-password', ['email' => 'nobody@example.com'])
        ->assertOk()
        ->assertJson(['message' => __('passwords.sent')]);

    Notification::assertNothingSent();
});

it('answers the same when the reset is throttled', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();
    $this->postJson('/api/auth/forgot-password', ['email' => $user->email])
        ->assertOk()
        ->assertJson(['message' => __('passwords.sent')]);
});

it('validates the forgot password email', function () {
    $this->postJson('/api/auth/forgot-password', ['email' => 'not-an-email'])
        ->assertJsonValidationErrors('email');
});

it('resets the password and revokes tokens', function () {
    $user = User::factory()->create();
    $user->createToken('old');
    $token = Password::createToken($user);

    $this->postJson('/api/auth/reset-password', [
        'token' => $token, 'email' => $user->email, 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!',
    ])->assertOk()->assertJson(['message' => __('passwords.reset')]);

    expect(Hash::check('NewPassword123!', $user->fresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0);
});

it('rejects an invalid reset token', function () {
    $user = User::factory()->create();

    $this->postJson('/api/auth/reset-password', [
        'token' => 'bogus', 'email' => $user->email, 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('rejects a weak or unconfirmed password', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->postJson('/api/auth/reset-password', [
        'token' => $token, 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short',
    ])->assertUnprocessable()->assertJsonValidationErrors('password');
});
