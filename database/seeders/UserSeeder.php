<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Creates (or updates) the store admin. Credentials come from the environment so that no
     * default password ships to production:  ADMIN_EMAIL / ADMIN_PASSWORD / ADMIN_NAME.
     * A demo customer is only created outside production.
     */
    public function run(): void
    {
        $email = config('app.admin.email') ?: 'admin@kidspare.shop';
        $password = config('app.admin.password');

        if (! $password) {
            if (app()->environment('production')) {
                $this->command?->error('ADMIN_PASSWORD is not set in .env (or the config cache is stale: run php artisan config:clear); skipping admin creation.');

                return;
            }
            $password = 'admin12345'; // local/dev only
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => config('app.admin.name') ?: 'Admin',
                'password' => $password,
                'type' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        if (! app()->environment('production')) {
            User::updateOrCreate(
                ['email' => 'customer@example.com'],
                ['name' => 'Demo Customer', 'password' => 'customer12345', 'type' => 'customer', 'email_verified_at' => now()]
            );
        }
    }
}
