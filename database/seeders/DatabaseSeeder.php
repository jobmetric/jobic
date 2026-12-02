<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Demo\DemoSeeder;
use Database\Seeders\Vuero\AdminUserSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(WebsiteInstallationSeeder::class);
        $this->call(FlatThemeSeeder::class);
        $this->call(AdminUserSeeder::class);
        if (config('installation.demo_data')) {
            $this->callWith(DemoSeeder::class, [
                'actor' => User::query()->where('email', 'admin@jobic.test')->firstOrFail(),
            ]);
        }
    }
}
