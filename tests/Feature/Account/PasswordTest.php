<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->user = User::factory()->create(['password' => Hash::make('old-password-1')]);
});

it('rejects a wrong current password', function () {
    $token = $this->user->createToken('a')->plainTextToken;

    $this->withToken($token)->putJson('/api/user/password', [
        'current_password' => 'nope',
        'password' => 'New-password-123!',
        'password_confirmation' => 'New-password-123!',
    ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
});

it('updates the password and revokes other tokens only', function () {
    $current = $this->user->createToken('current');
    $this->user->createToken('other');

    $this->withToken($current->plainTextToken)->putJson('/api/user/password', [
        'current_password' => 'old-password-1',
        'password' => 'New-password-123!',
        'password_confirmation' => 'New-password-123!',
    ])->assertOk();

    expect(Hash::check('New-password-123!', $this->user->fresh()->password))->toBeTrue()
        ->and($this->user->tokens()->pluck('name')->all())->toBe(['current']);
});
