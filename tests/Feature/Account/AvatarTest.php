<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
});

it('uploads an avatar', function () {
    $this->postJson('/api/user/avatar', ['avatar' => UploadedFile::fake()->image('a.png')])
        ->assertOk()->assertJsonPath('data.avatar_url', fn ($url) => $url !== null);

    Storage::disk('public')->assertExists($this->user->fresh()->avatar_path);
});

it('replaces and deletes the previous avatar file', function () {
    $this->postJson('/api/user/avatar', ['avatar' => UploadedFile::fake()->image('a.png')]);
    $old = $this->user->fresh()->avatar_path;

    $this->postJson('/api/user/avatar', ['avatar' => UploadedFile::fake()->image('b.png')])->assertOk();

    Storage::disk('public')->assertMissing($old);
    Storage::disk('public')->assertExists($this->user->fresh()->avatar_path);
});

it('rejects an avatar over 2048 KB', function () {
    $this->postJson('/api/user/avatar', ['avatar' => UploadedFile::fake()->image('big.png')->size(3000)])
        ->assertUnprocessable()->assertJsonValidationErrors('avatar');
});

it('deletes the avatar', function () {
    $this->postJson('/api/user/avatar', ['avatar' => UploadedFile::fake()->image('a.png')]);
    $path = $this->user->fresh()->avatar_path;

    $this->deleteJson('/api/user/avatar')->assertOk()->assertJsonPath('data.avatar_url', null);

    Storage::disk('public')->assertMissing($path);
    expect($this->user->fresh()->avatar_path)->toBeNull();
});
