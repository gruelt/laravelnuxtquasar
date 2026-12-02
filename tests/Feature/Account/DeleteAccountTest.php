<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

function deletableUser(bool $admin = false): User
{
    $factory = User::factory()->state(['password' => Hash::make('secret-password')]);

    return ($admin ? $factory->admin() : $factory)->create();
}

it('rejects a wrong password', function () {
    $user = deletableUser();
    Sanctum::actingAs($user);

    $this->deleteJson('/api/user', ['password' => 'wrong'])
        ->assertUnprocessable()->assertJsonValidationErrors('password');
    expect(User::find($user->id))->not->toBeNull();
});

it('deletes the account with the correct password', function () {
    $user = deletableUser();
    $token = $user->createToken('t')->plainTextToken;

    $this->withToken($token)->deleteJson('/api/user', ['password' => 'secret-password'])->assertNoContent();

    expect(User::find($user->id))->toBeNull();
});

it('refuses to delete the sole admin', function () {
    $user = deletableUser(admin: true);
    Sanctum::actingAs($user);

    $this->deleteJson('/api/user', ['password' => 'secret-password'])
        ->assertUnprocessable()->assertJsonValidationErrors('password');
    expect(User::find($user->id))->not->toBeNull();
});

it('lets one of two admins delete their account', function () {
    $user = deletableUser(admin: true);
    User::factory()->admin()->create();
    $token = $user->createToken('t')->plainTextToken;

    $this->withToken($token)->deleteJson('/api/user', ['password' => 'secret-password'])->assertNoContent();

    expect(User::find($user->id))->toBeNull();
});

it('throttles password attempts on account deletion', function () {
    Sanctum::actingAs(deletableUser());

    foreach (range(1, 6) as $i) {
        $this->deleteJson('/api/user', ['password' => 'wrong'])->assertUnprocessable();
    }

    $this->deleteJson('/api/user', ['password' => 'wrong'])->assertTooManyRequests();
});
