<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates the first admin. Demo data is opt-in:
     *   php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        User::query()->firstOrCreate(['email' => 'admin@radius.local'], [
            'name' => 'Administrator',
            'password' => 'ChangeMe#2026',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        if (app()->environment('local') && filter_var(env('SEED_DEMO', false), FILTER_VALIDATE_BOOL)) {
            $this->call(DemoSeeder::class);
        }
    }
}
