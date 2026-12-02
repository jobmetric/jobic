<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use JobMetric\Rolix\Models\Role;

/** Provide a user record for access management without creating a usable demo login. */
final class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'demo.editor@example.test'],
            ['name' => 'Jobic demo editor', 'status' => false, 'password' => Str::random(64)],
        );

        if ($user->wasRecentlyCreated) {
            $role = Role::query()->where('type', 'system')->where('name', 'Jobic demo content editor')->firstOrFail();
            $user->assignRole((int) $role->id);
        }
    }
}
