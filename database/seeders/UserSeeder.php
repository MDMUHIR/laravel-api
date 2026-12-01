<?php

namespace Database\Seeders;

use App\Models\User;
<<<<<<< HEAD
use Illuminate\Database\Seeder;
=======
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225

class UserSeeder extends Seeder
{
    /**
<<<<<<< HEAD
     * Creates (or updates) the store admin. Credentials come from the environment so that no
     * default password ships to production:  ADMIN_EMAIL / ADMIN_PASSWORD / ADMIN_NAME.
     * A demo customer is only created outside production.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@kidspare.shop');
        $password = env('ADMIN_PASSWORD');

        if (! $password) {
            if (app()->environment('production')) {
                $this->command?->error('ADMIN_PASSWORD is not set; skipping admin creation.');

                return;
            }
            $password = 'admin12345'; // local/dev only
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Admin'),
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
=======
     * Run the database seeds.
     */
    public function run(): void
    {
        User::where('id', '>', 0)->delete();

        User::create([
            'name' => 'admin',
            'email' => 'admin@gmail.com',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('admin'),
            'type' => 'admin',
        ]);
        User::create([
            'name' => 'customer',
            'email' => 'customer@gmail.com',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('customer'),
            'type' => 'customer',
        ]);
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
    }
}
