<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;

function verificationParams(User $user): array
{
    parse_str(parse_url((new VerifyEmail)->toMail($user)->actionUrl, PHP_URL_QUERY), $params);

    return $params;
}

it('sends a verification link pointing to the frontend', function () {
    $user = User::factory()->unverified()->create();
    $url = (new VerifyEmail)->toMail($user)->actionUrl;
    expect($url)->toStartWith('http://localhost:3000/verify-email?')->toContain('signature=');
});

it('verifies the email from the link parameters', function () {
    $user = User::factory()->unverified()->create();
    $params = verificationParams($user);
    Sanctum::actingAs($user);
    $this->postJson('/api/auth/email/verify', $params)->assertOk()->assertJsonStructure(['message', 'user']);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('verifies even when the app url changed after the link was signed', function () {
    $user = User::factory()->unverified()->create();
    $params = verificationParams($user);
    config(['app.url' => 'https://api.example.test']);
    URL::forceRootUrl('https://api.example.test');
    Sanctum::actingAs($user);
    $this->postJson('/api/auth/email/verify', $params)->assertOk();
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('is idempotent for an already verified user', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $this->postJson('/api/auth/email/verify', verificationParams($user))->assertOk();
});

it('rejects a tampered signature', function () {
    $user = User::factory()->unverified()->create();
    $params = verificationParams($user);
    Sanctum::actingAs($user);
    $this->postJson('/api/auth/email/verify', ['signature' => 'bad'] + $params)->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('rejects another user\'s link', function () {
    $owner = User::factory()->unverified()->create();
    $other = User::factory()->unverified()->create();
    $params = verificationParams($owner);
    Sanctum::actingAs($other);
    $this->postJson('/api/auth/email/verify', $params)->assertForbidden()->assertJsonPath('code', 'forbidden');
    expect($other->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('rejects an expired link', function () {
    $user = User::factory()->unverified()->create();
    $params = verificationParams($user);
    Sanctum::actingAs($user);
    $this->travel(61)->minutes();
    $this->postJson('/api/auth/email/verify', $params)->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('requires authentication to verify', function () {
    $user = User::factory()->unverified()->create();
    $this->postJson('/api/auth/email/verify', verificationParams($user))->assertUnauthorized();
});

it('resends the verification notification', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    Sanctum::actingAs($user);
    $this->postJson('/api/auth/email/verification-notification')->assertStatus(202);
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('does not resend to an already verified user', function () {
    Notification::fake();
    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/auth/email/verification-notification')->assertOk();
    Notification::assertNothingSent();
});

it('blocks unverified users from verified routes with a code', function () {
    Sanctum::actingAs(User::factory()->unverified()->create());
    $this->putJson('/api/user/preferences', ['theme_mode' => 'dark'])
        ->assertForbidden()
        ->assertJsonPath('code', 'email_not_verified')
        ->assertJsonPath('message', __('auth.email_not_verified'));
})->skip(fn () => ! Route::has('api.preferences.update'), 'route added in Task 9');
