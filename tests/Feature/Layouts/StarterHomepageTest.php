<?php

declare(strict_types=1);

namespace Tests\Feature\Layouts;

use App\Extensions\Module\JobicMenu\JobicMenu;
use App\Extensions\Theme\Parto\Parto;
use App\Extensions\Theme\Rozaneh\Rozaneh;
use App\Support\Extensions\Runtime;
use App\Models\User;
use App\Services\Extensions\Extensions;
use App\Services\Installation\Installation;
use App\Support\Installation\Connections;
use App\Support\Installation\Environment;
use App\Support\Installation\State;
use App\Support\Layouts\SiteThemes;
use Database\Seeders\WebsiteInstallationSeeder;
use Database\Seeders\FlatThemeSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use JobMetric\Extension\Models\Extension;
use JobMetric\Extension\Facades\ExtensionRegistry;
use JobMetric\Extension\Facades\InstalledExtensionsFile;
use JobMetric\Form\Http\Requests\FormBuilderRequest;
use JobMetric\Layout\Models\LayoutPage;
use JobMetric\Setting\Facades\Setting;
use JobMetric\Taxonomy\Models\Taxonomy;
use Tests\TestCase;
use Tests\Fixtures\WebsiteTheme\AlternateTheme;

class StarterHomepageTest extends TestCase
{
    use DatabaseMigrations;

    #[\PHPUnit\Framework\Attributes\DataProvider('installationPaths')]
    public function test_starter_extensions_install_and_render_the_homepage(bool $webInstaller): void
    {
        $this->withoutVite();
        $originalStorage = storage_path();
        $testStorage = sys_get_temp_dir().'/jobic-home-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($testStorage);
        $this->app->useStoragePath($testStorage);
        config([
            'extensions.runtime_path' => $testStorage.'/app/extensions',
            'extensions.installed_file' => $testStorage.'/app/installed_extensions.json',
        ]);

        try {
            if ($webInstaller) {
                File::put($testStorage.'/installation.sqlite', '');
                config([
                    'installation.completed' => false,
                    'database.connections.installation' => [
                        'driver' => 'sqlite',
                        'database' => $testStorage.'/installation.sqlite',
                        'foreign_key_constraints' => true,
                    ],
                ]);
                $environmentPath = $testStorage.'/.env';
                File::put($environmentPath, "INSTALLATION=\nINSTALLATION_STATUS=running\nINSTALLATION_TASK=1\n");
                File::ensureDirectoryExists($testStorage.'/state');
                $state = new State($testStorage.'/state');
                $state->write(['admin' => ['email' => 'owner@example.test']]);
                $connections = \Mockery::mock(Connections::class);
                $connections->shouldReceive('configureDatabase')->twice();
                $installer = new Installation(new Environment($environmentPath), $state, $connections);

                $this->assertTrue($installer->next([], ['owner' => 'starter-test'])->ok);
                $this->assertTrue($installer->next([], ['owner' => 'starter-test'])->ok);
                DB::setDefaultConnection('installation');
                config(['installation.completed' => true]);
            } else {
                $this->seed(\Database\Seeders\DatabaseSeeder::class);
            }

            $this->seed(WebsiteInstallationSeeder::class);

            $starter = Extension::whereNamespace(Rozaneh::class)->sole();
            $assignment = LayoutPage::query()->where('page', 'home')
                ->where('application', app(SiteThemes::class)->key($starter))->sole();
            $this->assertSame(2, $assignment->layout->layoutPlugins()->count());
            $this->get(route('home'))->assertOk()
                ->assertSee('starter-slideshow', false)
                ->assertSee('starter-articles', false);
            $module = Extension::whereNamespace(JobicMenu::class)->sole();
            $this->assertTrue($module->info['multiple']);
            $this->assertSame(['mega', 'cards', 'tree'], array_keys(app(SiteThemes::class)->menuViews()));
            $form = new FormBuilderRequest(app(JobicMenu::class)->form());
            $displayRules = ['menu_view' => $form->rules()['menu_view']];
            $this->assertTrue(Validator::make(['menu_view' => 'cards'], $displayRules)->passes());
            $this->assertFalse(Validator::make(['menu_view' => '../missing'], $displayRules)->passes());

            foreach (['Resources', 'Company'] as $ordering => $name) {
                $menu = Taxonomy::create(['type' => 'menu', 'status' => true]);
                $type = 'menu_'.$menu->id;
                $item = Taxonomy::create(['type' => $type, 'status' => true]);
                $item->translations()->create(['locale' => 'en', 'field' => 'name', 'value' => $name]);
                $item->metas()->create(['key' => 'menu_link_driver', 'value' => 'external', 'is_json' => false]);
                $item->metas()->create(['key' => 'menu_link_data', 'value' => '{"menu_link_url":"https://example.com/'.strtolower($name).'"}', 'is_json' => true]);
                Taxonomy::create(['type' => $type, 'parent_id' => $item->id, 'status' => true]);
                $hidden = Taxonomy::create(['type' => $type, 'status' => false]);
                $hidden->translations()->create(['locale' => 'en', 'field' => 'name', 'value' => 'Hidden menu item']);
                $instance = $module->plugins()->create([
                    'name' => $name, 'status' => true,
                    'fields' => ['menu_id' => $menu->id, 'menu_view' => ['mega', 'cards'][$ordering]],
                ]);
                $assignment->layout->layoutPlugins()->create(['position' => 'content', 'ordering' => $ordering + 1, 'plugin_id' => $instance->id]);

                $tree = app(JobicMenu::class)->handle(['menu_id' => $menu->id, 'menu_view' => 'tree']);
                $this->assertStringContainsString('site-menu--tree', $tree);
                $this->assertStringContainsString('<summary>'.$name.'</summary>', $tree);
                $this->assertStringContainsString('class="site-menu site-menu--start"', app(JobicMenu::class)->handle(['menu_id' => $menu->id, 'menu_view' => '../missing']));
            }

            $this->get(route('home'))->assertOk()
                ->assertSee('site-menu--mega', false)
                ->assertSee('site-menu--cards', false)
                ->assertSeeInOrder(['https://example.com/resources', 'https://example.com/company'])
                ->assertDontSee('Hidden menu item');

            $user = User::factory()->create();
            $this->actingAs($user);
            foreach (['en' => 'Rozaneh', 'fa' => 'روزنه'] as $locale => $label) {
                $user->forceFill(['ui_preferences' => ['locale' => $locale]])->save();
                $this->get(route('admin.settings.themes.index'))->assertOk()
                    ->assertSee('data-active-theme', false)->assertSee($label)
                    ->assertDontSee('id="extension-table"', false);
            }

            $headerMenu = Taxonomy::create(['type' => 'menu', 'status' => true]);
            $headerMenu->translations()->create(['locale' => 'en', 'field' => 'name', 'value' => 'Header navigation']);
            $headerItem = Taxonomy::create(['type' => 'menu_'.$headerMenu->id, 'status' => true]);
            $headerItem->translations()->create(['locale' => 'en', 'field' => 'name', 'value' => 'Header link']);
            $theme = Extension::whereNamespace(Rozaneh::class)->sole();
            $tableInput = ['draw' => 1, 'start' => 0, 'length' => 100];
            $this->getJson(route('admin.settings.themes.data', $tableInput))->assertOk()
                ->assertJsonPath('data.data.0.type', 'Theme')->assertDontSee(JobicMenu::class);
            $this->getJson(route('admin.settings.extensions.data', $tableInput))->assertOk()
                ->assertDontSee('theme_jobic_starter_theme')->assertJsonMissing(['type' => 'Theme']);
            $alternate = Extension::create([
                'extension' => 'Theme', 'name' => 'AlternateTheme', 'namespace' => AlternateTheme::class,
                'info' => ['extension' => 'Theme', 'name' => 'AlternateTheme', 'version' => '1.0.0', 'multiple' => false],
            ]);
            ExtensionRegistry::register('Theme', AlternateTheme::class);
            InstalledExtensionsFile::syncFromDatabase($this->app);
            $runtime = app(Runtime::class);
            $runtime->set(AlternateTheme::class, false);
            $this->get(route('admin.settings.themes.index', ['search' => 'Alternate theme']))->assertOk()
                ->assertSee('data-theme-name="Alternate theme"', false)
                ->assertSee('class="theme-gallery__panel theme-gallery__current"', false);
            $this->get(route('admin.settings.themes.index', ['search' => 'No matching theme']))->assertOk()
                ->assertSee(trans('extensions.search_empty'));
            Setting::dispatchByForm('jobic_site', ['jobic_site_active_theme' => $assignment->application]);
            $activate = fn (string $namespace) => $this->postJson(route('admin.settings.extensions.activate'), [
                'namespace' => $namespace, '_version' => app(Extensions::class)->version($namespace), 'confirm' => 1,
            ]);
            $activate(AlternateTheme::class)->assertOk();
            $this->assertSame(app(SiteThemes::class)->key($alternate), app(SiteThemes::class)->activeKey());
            $this->assertFalse($runtime->active(Rozaneh::class));
            $this->assertDatabaseHas($assignment->getTable(), [
                'application' => $assignment->application, 'page' => 'home', 'layout_id' => $assignment->layout_id,
            ]);
            $this->get(route('admin.settings.themes.index'))->assertOk()->assertSee(trans('layouts.theme_missing_homepage'));
            $this->postJson(route('admin.settings.extensions.deactivate'), [
                'namespace' => AlternateTheme::class, '_version' => app(Extensions::class)->version(AlternateTheme::class),
            ])->assertUnprocessable();
            $activate(Rozaneh::class)->assertOk();
            $this->assertSame($assignment->application, app(SiteThemes::class)->activeKey());
            $this->assertFalse($runtime->active(AlternateTheme::class));
            if (! $webInstaller) {
                $this->seed(FlatThemeSeeder::class);
                $flat = Extension::whereNamespace(Parto::class)->sole();
                $flatPage = LayoutPage::query()->where('application', app(SiteThemes::class)->key($flat))
                    ->where('page', 'home')->sole();
                $this->assertSame(2, $flatPage->layout->layoutPlugins()->count());
                $this->assertFalse($runtime->active(Parto::class));
                $activate(Parto::class)->assertOk();
                $this->get(route('home'))->assertOk()->assertSee('data-flat-theme', false)
                    ->assertSee('starter-slideshow', false)->assertSee('starter-articles', false);
                $activate(Rozaneh::class)->assertOk();
                $this->get(route('home'))->assertOk()->assertDontSee('data-flat-theme', false);
            }
            $instance = $theme->plugins()->sole();
            $route = route('admin.settings.extensions.plugins.update', [$theme->id, $instance->id]);
            $settings = ['_version' => app(Extensions::class)->pluginVersion($instance), 'name' => $instance->name, 'status' => 1];

            $this->get(route('admin.settings.extensions.plugins.edit', [$theme->id, $instance->id]))
                ->assertOk()->assertSee('منوی اصلی')->assertSee('Header navigation');
            $this->postJson($route, $settings + ['fields' => ['main_menu_id' => $headerItem->id]])
                ->assertUnprocessable()->assertJsonValidationErrors('fields.main_menu_id');
            $saved = $this->postJson($route, $settings + ['fields' => ['main_menu_id' => $headerMenu->id]])->assertOk();
            $this->get(route('home'))->assertOk()
                ->assertSeeInOrder(['class="site-header-menu"', 'Header link', '</header>', 'site-menu--mega'], false);

            $settings['_version'] = $saved->json('data.version');
            $this->postJson($route, $settings + ['fields' => ['main_menu_id' => null]])->assertOk();
            $this->get(route('home'))->assertOk()->assertDontSee('class="site-header-menu"', false);
        } finally {
            DB::setDefaultConnection('sqlite');
            DB::purge('installation');
            $this->app->useStoragePath($originalStorage);
            File::deleteDirectory($testStorage);
        }
    }

    public static function installationPaths(): array
    {
        return ['fresh seed' => [false], 'web installer' => [true]];
    }
}
