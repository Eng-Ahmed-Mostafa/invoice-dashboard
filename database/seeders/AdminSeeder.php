<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Create (or promote) the admin account from ADMIN_EMAIL / ADMIN_PASSWORD.
     *
     * The password is never stored in the repository: it is read from the
     * environment, and when either variable is missing the seeder skips instead
     * of inventing credentials.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (blank($email) || blank($password)) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD are not set - skipping the admin account.');

            return;
        }

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Admin',
                'password' => $password,
                'role' => 'admin',
            ]
        );

        if (! $admin->wasRecentlyCreated && $admin->role !== 'admin') {
            $admin->forceFill(['role' => 'admin'])->save();
        }

        $this->command?->info("Admin account ready: {$email}");
    }
}
