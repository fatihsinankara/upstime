<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Production-safe seed: nothing is created by default.
     * Create an admin with `php artisan upstime:admin`.
     * For a local demo run `php artisan db:seed --class=DemoSeeder`.
     */
    public function run(): void
    {
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
