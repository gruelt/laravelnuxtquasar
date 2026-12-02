<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application's roles.
     */
    public function run(): void
    {
        $roles = [
            Role::User => ['level' => 10, 'description' => 'Standard user'],
            Role::Manager => ['level' => 50, 'description' => 'Manager'],
            Role::Admin => ['level' => 100, 'description' => 'Administrator'],
        ];

        foreach ($roles as $name => $attributes) {
            Role::query()->updateOrCreate(['name' => $name], $attributes + ['active' => true]);
        }
    }
}
