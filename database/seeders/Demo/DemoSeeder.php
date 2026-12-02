<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use Database\Seeders\InstallationSeeder;
use Database\Seeders\Vuero\AdminUserSeeder;
use Illuminate\Database\Seeder;

/** Seed an explicit, rerunnable tour of the CMS without running on ordinary installs. */
final class DemoSeeder extends Seeder
{
    public function run(?User $actor = null): void
    {
        $this->call(InstallationSeeder::class);
        if ($actor === null) {
            $this->call(AdminUserSeeder::class);
            $actor = User::query()->where('email', 'admin@jobic.test')->firstOrFail();
        }
        $this->call(DemoRolesSeeder::class);
        $this->call(DemoUsersSeeder::class);
        $this->call(DemoSettingsSeeder::class);
        $this->call(DemoMediaSeeder::class);
        $this->call(DemoTaxonomiesSeeder::class);
        $this->callWith(DemoPostsSeeder::class, ['actor' => $actor]);
        $this->call(DemoMenusSeeder::class);
        $this->callWith(DemoWorkflowSeeder::class, ['actor' => $actor]);
        $this->call(DemoWebsiteSeeder::class);
    }
}
