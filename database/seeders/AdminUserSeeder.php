<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Create the first admin from ADMIN_EMAIL/ADMIN_PASSWORD in .env.
     * Only runs while no user exists yet — the invite flow is the only
     * way in afterwards, so this closes the chicken-and-egg problem
     * without leaving a standing way to mint extra admins.
     */
    public function run(): void
    {
        if (User::query()->exists()) {
            return;
        }

        $email = config('fail4free.admin_email');
        $password = config('fail4free.admin_password');

        if (! $email || ! $password) {
            $this->command?->error('ADMIN_EMAIL/ADMIN_PASSWORD nicht gesetzt — kein Admin angelegt.');

            return;
        }

        User::forceCreate([
            'name' => 'Admin',
            'email' => $email,
            'password' => $password,
            'is_admin' => true,
        ]);
    }
}
