<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:make-admin {email : The email address of the user to promote}')]
#[Description('Grant the admin role to an existing user')]
class MakeAdminCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error(__('No user found with this email address.'));

            return self::FAILURE;
        }

        $admin = Role::query()->firstOrCreate(
            ['name' => Role::Admin],
            ['description' => 'Administrator', 'active' => true, 'level' => 100],
        );

        $user->roles()->syncWithoutDetaching([$admin->id]);

        $this->info(__(':email is now an administrator.', ['email' => $user->email]));

        return self::SUCCESS;
    }
}
