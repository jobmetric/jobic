<?php

declare(strict_types=1);

namespace Tests\Feature\Users;

use App\Facades\Hooks;
use App\Models\User;
use App\Support\Installation\Environment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use JobMetric\Rolix\Models\Role;
use Tests\TestCase;

final class SessionStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_confirmed_supported_changes_write_the_session_driver(): void
    {
        $actor = User::factory()->create();
        $path = tempnam(sys_get_temp_dir(), 'jobic-env-');
        $cache = $path.'.cache';
        file_put_contents($path, "SESSION_DRIVER=file\nOTHER_SETTING=keep\n");
        file_put_contents($cache, 'test cache');
        $env = new Environment($path, $cache);
        $this->app->instance(Environment::class, $env);
        $this->app->instance('jobic.session_driver_override', false);
        try {
            config(['session.driver' => 'array']);
            $url = route('admin.users.session-storage.enable');
            $viewer = User::factory()->create();
            $role = Role::query()->create([
                'type' => 'system', 'name' => 'Session viewer', 'allow' => ['admin.users.view', 'admin.user_sessions.view'],
                'deny' => [], 'is_super' => false, 'is_default' => false, 'ordering' => 1,
            ]);
            $viewer->assignRole($role);
            $this->actingAs($viewer)->postJson($url, ['confirmed' => true])->assertForbidden();
            $this->actingAs($actor)->postJson($url)->assertUnprocessable();
            $this->app->instance('jobic.session_driver_override', 'file');
            $this->postJson($url, ['confirmed' => true])->assertConflict();
            $this->app->instance('jobic.session_driver_override', false);
            config(['session.table' => 'missing_sessions']);
            $this->postJson($url, ['confirmed' => true])->assertConflict();
            config(['session.table' => 'sessions']);
            $this->assertSame('file', $env->read()['SESSION_DRIVER']);

            $allow = false;
            $events = [];
            $context = ['user_id' => $actor->id, 'driver' => 'database'];
            Hooks::addAction('jobic.settings.session_storage.saving', function ($data) use (&$allow, &$events, $context): void {
                $this->assertSame($context, $data);
                $events[] = 'saving';
                if (!$allow) {
                    throw ValidationException::withMessages(['confirmed' => 'Veto']);
                }
            });
            Hooks::addAction('jobic.settings.session_storage.saved', function ($data) use (&$events, $context, $env): void {
                $this->assertSame($context, $data);
                $this->assertSame('database', $env->read()['SESSION_DRIVER']);
                $events[] = 'saved';
            });
            $this->postJson($url, ['confirmed' => true])->assertUnprocessable();
            $this->assertSame('file', $env->read()['SESSION_DRIVER']);
            $allow = true;
            $this->postJson($url, ['confirmed' => true, 'driver' => 'redis'])->assertOk();
            $this->assertSame(['saving', 'saving', 'saved'], $events);
            $this->assertSame(['SESSION_DRIVER' => 'database', 'OTHER_SETTING' => 'keep'], $env->read());
            $this->assertFileDoesNotExist($cache);
        } finally {
            foreach ([$path, $cache, $path.'.lock'] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }
}
