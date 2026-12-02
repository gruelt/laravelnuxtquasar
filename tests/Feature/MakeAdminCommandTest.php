<?php

use App\Models\User;

it('grants the admin role to an existing user', function () {
    $user = User::factory()->create();

    $this->artisan('app:make-admin', ['email' => $user->email])->assertSuccessful();

    expect($user->roles()->pluck('name')->all())->toContain('admin');
});

it('fails for an unknown email', function () {
    $this->artisan('app:make-admin', ['email' => 'nobody@example.com'])->assertFailed();
});
