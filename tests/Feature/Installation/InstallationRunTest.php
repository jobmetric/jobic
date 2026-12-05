<?php

declare(strict_types=1);

namespace Tests\Feature\Installation;

use App\Services\Installation\Installation;
use App\Support\Installation\Connections;
use App\Support\Installation\Environment;
use App\Support\Installation\State;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class InstallationRunTest extends TestCase
{
    private string $directory;

    private Environment $environment;

    private State $state;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->directory = storage_path('framework/testing/run-'.bin2hex(random_bytes(8)));
        File::ensureDirectoryExists($this->directory.'/public');
        File::ensureDirectoryExists($this->directory.'/media');
        touch($this->directory.'/database.sqlite');
        $this->app->usePublicPath($this->directory.'/public');
        config(['filesystems.links' => [public_path('storage') => $this->directory.'/media'], 'installation.completed' => false]);
        $this->environment = new Environment($this->directory.'/.env');
        file_put_contents($this->environment->path, "INSTALLATION=\nINSTALLATION_STATUS=configuring\nINSTALLATION_STEP=5\nINSTALLATION_TASK=0\nDB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_PORT=3306\nDB_DATABASE=unused\nDB_USERNAME=installer\nREDIS_HOST=127.0.0.1\nREDIS_PORT=6379\nREDIS_SCHEME=tcp\nREDIS_DB=0\nREDIS_CACHE_DB=1\n");
        $this->state = new State($this->directory.'/state');
        $this->state->locked(fn () => $this->state->write(['admin' => [
            'name' => 'Owner', 'email' => 'owner@example.test', 'password' => Hash::make('secure-password'),
        ]]));
        $connections = Mockery::mock(Connections::class);
        $connections->shouldReceive('configureDatabase')->andReturnUsing(function (): void {
            config(['database.connections.installation' => ['driver' => 'sqlite', 'database' => $this->directory.'/database.sqlite', 'prefix' => '', 'foreign_key_constraints' => true]]);
            DB::purge('installation');
        });
        $connections->shouldReceive('database')->andReturnNull();
        $connections->shouldReceive('redis')->andReturnNull();
        $this->app->instance(Environment::class, $this->environment);
        $this->app->instance(State::class, $this->state);
        $service = Mockery::mock(Installation::class, [$this->environment, $this->state, $connections])->makePartial();
        $service->shouldReceive('requirements')->andReturn(['php' => true]);
        $this->app->instance(Installation::class, $service);
        $this->withSession(['installation_owner' => 'owner']);
    }

    protected function tearDown(): void
    {
        DB::purge('installation');
        // Remove the link itself before recursively deleting the sandbox.
        $link = $this->directory.'/public/storage';
        if (@readlink($link) !== false || is_link($link)) {
            if (PHP_OS_FAMILY === 'Windows') {
                rmdir($link);
            } else {
                unlink($link);
            }
        }
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_installation_runs_real_migrations_and_only_creates_requested_admin(): void
    {
        $this->postJson(route('installation.start'), ['website_profile' => 'unknown'])->assertUnprocessable();
        $this->postJson(route('installation.start'), ['website_profile' => 'empty'])
            ->assertOk()->assertJsonPath('data.website_profile', 'empty');
        $this->postJson(route('installation.start'), ['website_profile' => 'digital'])
            ->assertOk()->assertJsonPath('data.website_profile', 'empty');
        for ($task = 0; $task < 6; $task++) {
            $this->postJson(route('installation.next'))->assertOk()->assertJsonPath('data.task', $task + 1);
        }
        $this->assertSame('completed', $this->environment->read()['INSTALLATION_STATUS']);
        $this->assertNotEmpty($this->environment->read()['INSTALLATION']);
        $this->assertSame([], $this->state->read());
        $this->assertSame(1, DB::connection('installation')->table('users')->count());
        $this->assertSame('owner@example.test', DB::connection('installation')->table('users')->value('email'));
        $this->assertTrue(DB::connection('installation')->getSchemaBuilder()->hasTable('sessions'));
        $this->assertSame(0, DB::connection('installation')->table('settings')->count());
        foreach (['metas', 'translations', 'languages', 'flows', 'flow_states', 'flow_tasks'] as $table) {
            $this->assertTrue(DB::connection('installation')->getSchemaBuilder()->hasTable($table), $table);
        }
        $this->postJson(route('installation.next'))->assertForbidden();
        config(['database.default' => 'installation']);
        $this->post(route('login.store'), ['email' => 'owner@example.test', 'password' => 'secure-password'])
            ->assertRedirect(route('admin.dashboard', absolute: false));
        $this->assertAuthenticated();

    }

    public function test_failed_storage_task_resumes_without_recreating_admin(): void
    {
        $mediaDisk = config('media.collections.public.disk');
        config(['filesystems.disks.'.$mediaDisk.'.root' => $this->directory.'/media']);
        File::copyDirectory(base_path('public/assets/vendor/language/flags'), public_path('assets/vendor/language/flags'));
        File::ensureDirectoryExists(public_path('images/themes/rozaneh'));
        foreach (['hero.webp', 'courtyard.webp'] as $cover) {
            File::copy(base_path('public/images/themes/rozaneh/'.$cover), public_path('images/themes/rozaneh/'.$cover));
        }

        $this->get(route('installation.intro'))->assertOk()
            ->assertSee('Choose a starting website')
            ->assertSee('name="website_profile" value="empty" checked', false)
            ->assertSee('name="website_profile" value="digital"', false);
        $this->postJson(route('installation.start'), ['website_profile' => 'digital'])
            ->assertOk()->assertJsonPath('data.website_profile', 'digital');
        for ($task = 0; $task < 4; $task++) {
            $this->postJson(route('installation.next'))->assertOk();
        }
        file_put_contents($this->directory.'/public/storage', 'conflict');
        $this->postJson(route('installation.next'))->assertUnprocessable()->assertJsonPath('data.task', 4)->assertJsonPath('data.status', 'failed');
        $this->assertEmpty($this->environment->read()['INSTALLATION']);
        $this->assertSame(1, DB::connection('installation')->table('users')->count());
        $this->assertSame(0, DB::connection('installation')->table('media')->count());
        $this->environment->write(['INSTALLATION_LOCALE' => 'fa']);
        $this->get(route('installation.intro'))->assertOk()
            ->assertSee('وب‌سایت دیجیتال')
            ->assertSee('data-website-options disabled', false)
            ->assertSee('name="website_profile" value="digital" checked', false);
        unlink($this->directory.'/public/storage');
        $this->postJson(route('installation.next'))->assertOk()->assertJsonPath('data.task', 5);
        $this->assertSame(0, DB::connection('installation')->table('media')->count());
        $slide = public_path('images/themes/rozaneh/courtyard.webp');
        File::delete($slide);
        $this->postJson(route('installation.next'))->assertUnprocessable()->assertJsonPath('data.task', 5);
        $this->assertSame(0, DB::connection('installation')->table('media')->count());
        $this->assertSame(0, DB::connection('installation')->table('posts')->count());
        File::copy(base_path('public/images/themes/rozaneh/courtyard.webp'), $slide);
        $this->postJson(route('installation.next'))->assertOk()->assertJsonPath('data.completed', true);
        $this->assertSame(1, DB::connection('installation')->table('users')->count());
        $folder = DB::connection('installation')->table('media')->where('type', 'c')->where('name', 'Jobic')->sole();
        $this->assertSame(12, DB::connection('installation')->table('media')->where('parent_id', $folder->id)->count());
    }

    public function test_concurrent_mutation_cannot_obtain_installation_lock(): void
    {
        $lock = fopen($this->state->directory.'/state.lock', 'c');
        flock($lock, LOCK_EX);
        try {
            $this->postJson(route('installation.start'))->assertConflict();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
        $this->assertSame('configuring', $this->environment->read()['INSTALLATION_STATUS']);
    }
}
