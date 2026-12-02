<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Attach the admin role after creating the user.
     */
    public function admin(): static
    {
        return $this->withRole(Role::Admin, 100);
    }

    /**
     * Attach the manager role after creating the user.
     */
    public function manager(): static
    {
        return $this->withRole(Role::Manager, 50);
    }

    /**
     * Give the user a confirmed two factor setup in Fortify's storage format.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt(app(Google2FA::class)->generateSecretKey()),
            'two_factor_recovery_codes' => encrypt(json_encode(
                collect(range(1, 8))->map(fn (): string => Str::random(10).'-'.Str::random(10))->all(),
            )),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Attach the given role (created with its seeded level if missing) after creating.
     */
    protected function withRole(string $name, int $level): static
    {
        return $this->afterCreating(function (User $user) use ($name, $level): void {
            $role = Role::query()->firstOrCreate(['name' => $name], ['level' => $level, 'active' => true]);

            $user->roles()->syncWithoutDetaching([$role->id]);
        });
    }
}
