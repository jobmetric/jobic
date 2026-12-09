<?php

declare(strict_types=1);

namespace Tests\Feature\Layouts;

use App\Extensions\Module\JobicMenu\JobicMenu;
use App\Extensions\Module\JobicStarterArticles\JobicStarterArticles;
use App\Extensions\Theme\Parto\Parto;
use App\Extensions\Theme\Rozaneh\Rozaneh;
use App\Facades\Hooks;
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
use JobMetric\Post\Models\Post;
use JobMetric\Post\Models\PostPublicationStream;
use JobMetric\Post\Services\PostLifecycle;
use JobMetric\Setting\Facades\Setting;
use JobMetric\Taxonomy\Models\Taxonomy;
use Tests\TestCase;
use Tests\Fixtures\WebsiteTheme\AlternateTheme;

class StarterHomepageTest extends TestCase
{
    use DatabaseMigrations;

    public function test_articles_module_renders_all_registered_layouts(): void
    {
        $manifest = json_decode(file_get_contents(app_path('Extensions/Module/JobicStarterArticles/extension.json')), true, flags: JSON_THROW_ON_ERROR);
        $fields = collect($manifest['form']['sections'][0]['groups'])->flatMap(fn (array $group): array => $group['fields'])->keyBy('name');
        $layouts = array_keys($fields['layout']['options']);
        $this->assertCount(31, $layouts);
        $this->assertCount(10, array_filter($layouts, static fn (string $layout): bool => str_starts_with($layout, 'rozaneh-')));
        $module = app(JobicStarterArticles::class);

        foreach (['en', 'fa'] as $locale) {
            app()->setLocale($locale);
            foreach ($layouts as $layout) {
                $this->assertNotSame($fields['layout']['options'][$layout], __($fields['layout']['options'][$layout]));
                $html = $module->handle(['layout' => $layout, 'show_samples' => '1']);
                $this->assertStringContainsString('data-articles-layout="'.$layout.'"', $html);
                $this->assertStringContainsString('article-tile--'.$layout, $html);
                $this->assertStringContainsString(__('site.articles.0.0'), $html);
            }
        }
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('installationPaths')]
    public function test_starter_extensions_install_and_render_the_homepage(bool $webInstaller, bool $demo = false): void
    {
        $this->withoutVite();
        $originalStorage = storage_path();
        $testStorage = sys_get_temp_dir().'/jobic-home-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($testStorage);
        $this->app->useStoragePath($testStorage);
        config([
            'extensions.runtime_path' => $testStorage.'/app/extensions',
            'extensions.installed_file' => $testStorage.'/app/installed_extensions.json',
            'filesystems.disks.'.config('media.collections.public.disk').'.root' => $testStorage.'/media',
            'installation.demo_data' => $demo,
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
                File::put($environmentPath, "INSTALLATION=\nINSTALLATION_STATUS=configuring\nINSTALLATION_STEP=5\nINSTALLATION_TASK=1\n");
                File::ensureDirectoryExists($testStorage.'/state');
                $state = new State($testStorage.'/state');
                $state->write(['admin' => [
                    'name' => 'Installation owner',
                    'email' => 'owner@example.test',
                    'password' => \Illuminate\Support\Facades\Hash::make('test-installation-password'),
                ]]);
                $connections = \Mockery::mock(Connections::class);
                $connections->shouldReceive('configureDatabase')->times(4);
                $installer = new Installation(new Environment($environmentPath), $state, $connections);

                $this->assertTrue($installer->start(['website_profile' => $demo ? 'digital' : 'empty'], ['owner' => 'starter-test'])->ok);
                foreach ([1, 2, 3] as $task) {
                    $this->assertTrue($installer->next([], ['owner' => 'starter-test'])->ok);
                }
                $this->assertSame(0, DB::connection('installation')->table('media')->count());
                // This test exercises profile import. InstallationRunTest covers the storage link.
                (new Environment($environmentPath))->write(['INSTALLATION_TASK' => 5]);
                $this->assertTrue($installer->next([], ['owner' => 'starter-test'])->ok);
                DB::setDefaultConnection('installation');
                config(['installation.completed' => true]);
            } else {
                $this->seed(\Database\Seeders\DatabaseSeeder::class);
            }

            if (! $webInstaller) {
                $this->seed(WebsiteInstallationSeeder::class);
            }

            if ($demo) {
                $ownerEmail = $webInstaller ? 'owner@example.test' : 'admin@jobic.test';
                $owner = User::query()->where('email', $ownerEmail)->sole();
                $this->assertSame($webInstaller ? 0 : 1, User::query()->where('email', 'admin@jobic.test')->count());
                $this->assertSame(! $webInstaller, User::query()->where('email', 'demo.editor@example.test')->exists());
                $this->assertSame($webInstaller ? 8 : 10, Post::query()->where('type', 'post')->count());
                $this->assertSame(2, Post::query()->where('type', 'page')->count());
                $this->assertSame($webInstaller ? 0 : 1, \JobMetric\Post\Models\PostWorkflowDefinition::query()->where('state', 'active')->count());
                $board = \App\Models\ContentBoard::query()->where('name', 'Jobic demo editorial board')->first();
                $this->assertSame(! $webInstaller, Extension::whereNamespace(Parto::class)->exists());
                $demoTheme = Extension::whereNamespace(Rozaneh::class)->sole();
                $themeSettings = $demoTheme->plugins()->sole()->fields->getArrayCopy();
                $this->assertNotEmpty($themeSettings['main_menu_plugin_id'] ?? null, json_encode(array_keys($themeSettings)));
                $demoHomepage = LayoutPage::query()->where('application', app(SiteThemes::class)->key($demoTheme))
                    ->where('page', 'home')->sole();
                $contentSettings = $demoHomepage->layout->layoutPlugins()->where('position', 'content')
                    ->sole()->plugin->fields->getArrayCopy();
                $this->assertCount(8, $contentSettings['content_ids'] ?? [], json_encode(array_keys($contentSettings)));
                $this->assertSame(8, Post::query()->whereKey($contentSettings['content_ids'])->where('type', 'post')->count());
                if ($webInstaller) {
                    $folder = \JobMetric\Media\Models\Media::query()->where('type', 'c')->where('name', 'Jobic')->sole();
                    $this->assertSame(12, \JobMetric\Media\Models\Media::query()->where('parent_id', $folder->id)->count());
                    $menu = Taxonomy::query()->where('type', 'menu')->sole();
                    $this->assertSame(4, Taxonomy::query()->where('type', 'menu_'.$menu->id)->count());
                    $this->assertSame(1, Taxonomy::query()->where('type', 'category')->count());
                    $this->assertSame(2, Taxonomy::query()->where('type', 'tag')->count());
                    $this->assertSame('brand-dribbble:#dd8d31', $contentSettings['heading_icon']);
                    $this->assertSame('1', $contentSettings['show_date']);
                    $slideFields = $demoHomepage->layout->layoutPlugins()->where('position', 'top')->sole()->plugin->fields;
                    $this->assertSame('rotate', $slideFields['carousel_effect']);
                    $this->assertSame('5', $slideFields['carousel_autoplay']);
                    $this->assertSame('1', $slideFields['carousel_loop']);
                    $cover = (int) Setting::get('jobic_seo_open_graph_image');
                    $this->assertSame('rozaneh-courtyard', \JobMetric\Media\Models\Media::findOrFail($cover)->name);
                    $this->assertCount(2, app(\App\Services\Settings\SocialNetworks::class)->configured());
                    $archive = $this->withSession(['site_locale' => 'fa'])->get('/blog')->assertOk();
                    $secondArchive = $this->get('/blog?page=2')->assertOk();
                    $this->assertSame(6, substr_count($archive->getContent(), 'class="blog-index__card"'));
                    $this->assertSame(2, substr_count($secondArchive->getContent(), 'class="blog-index__card"'));
                    $articles = Post::query()->whereKey($contentSettings['content_ids'])->get();
                    $pages = Post::query()->where('type', 'page')->get();
                    foreach ($articles->concat($pages) as $entry) {
                        $entryUrl = \App\Support\PublicContentUrl::for($entry);
                        if ($entry->type === 'post') {
                            $this->assertStringContainsString($entryUrl, $archive->getContent().$secondArchive->getContent());
                            $this->assertSame('Digital life and work', $entry->taxonomies()
                                ->wherePivot('collection', 'categories')->sole()->getTranslation('name', 'en'));
                            $tag = $entry->taxonomies()->wherePivot('collection', 'tags')->sole();
                            $expectedTag = in_array($entry->slug, ['digital-studio', 'designing-accessible-products', 'privacy-by-default', 'better-product-feedback'], true)
                                ? 'Digital products' : 'Digital work practices';
                            $this->assertSame($expectedTag, $tag->getTranslation('name', 'en'));
                        }
                        $image = $entry->files()->wherePivot('collection', 'base')->sole();
                        $this->assertSame($folder->id, $image->parent_id);
                        $source = \Database\Seeders\SamplePagesSeeder::coverPath($entry->slug);
                        $stored = \Illuminate\Support\Facades\Storage::disk($image->disk)
                            ->get(app(\JobMetric\Media\FileManager::class)->path($image));
                        $this->assertSame(hash_file('sha256', $source), hash('sha256', $stored));
                        foreach (['en', 'fa'] as $locale) {
                            $this->withSession(['site_locale' => $locale])->get($entryUrl)->assertOk()
                                ->assertSee($entry->getTranslation('title', $locale))
                                ->assertSee($image->uuid);
                        }
                    }
                }
                $this->assertSame(0, Post::query()->whereKey($contentSettings['content_ids'])
                    ->whereHas('metas', fn ($meta) => $meta->where('key', 'jobic_demo_key')->whereIn('value', ['about-page', 'contact-page']))->count());
                $this->withSession(['site_locale' => 'en'])->get(route('home'))->assertOk()
                    ->assertSee('starter-slide--banner', false)->assertSee('data-rozaneh-navigation', false)
                    ->assertSee(route('legal.privacy'))->assertSee('A practical AI workflow')->assertSee('Digital studio')
                    ->assertSee(route('site.page', ['slug' => 'about-us']))->assertSee(route('site.page', ['slug' => 'contact-us']))
                    ->assertSee(route('site.blog'))
                    ->assertSee('Digital notes that last')
                    ->assertSee('Better feedback for digital products')->assertDontSee('Website news draft');
                $article = Post::query()->where('type', 'post')
                    ->whereHas('slugRecord', fn ($slug) => $slug->where('slug', 'practical-ai-workflows'))->sole();
                $this->assertTrue(LayoutPage::query()->where('application', app(SiteThemes::class)->key($demoTheme))
                    ->where('page', 'blog')->exists());
                if ($webInstaller && ! \Illuminate\Support\Facades\Route::has('jobic.taxonomy-list.archive')) {
                    require app_path('Extensions/Module/JobicTaxonomyList/routes/route.php');
                    \Illuminate\Support\Facades\Route::getRoutes()->refreshNameLookups();
                }
                $blog = $this->get('/blog')->assertOk()->assertSee('Latest articles')->assertDontSee('Website news draft');
                $secondBlog = $this->get('/blog?page=2')->assertOk();
                $this->assertStringContainsString('/blog/practical-ai-workflows', $blog->getContent().$secondBlog->getContent());
                if ($webInstaller) {
                    $blog->assertSeeInOrder(['data-articles-layout="weekly"', 'data-taxonomy-layout="postcards"',
                        'id="latest-articles"', 'data-free-layout="editorial-banner"'], false);
                    $this->get('/blog?category=digital-life-and-work')->assertOk()
                        ->assertSee('category=digital-life-and-work&amp;page=2#latest-articles', false);
                    $this->get('/blog?category=missing-category')->assertNotFound();
                }
                foreach (['/about-us', '/contact-us', \App\Support\PublicContentUrl::for($article)] as $path) {
                    $this->get($path)->assertOk()->assertSee('class="rozaneh-header"', false)
                        ->assertSee('class="rozaneh-footer"', false)->assertSee('data-rozaneh-navigation', false);
                }

                $this->actingAs($owner);
                if ($webInstaller) {
                    $owner->forceFill(['ui_preferences' => ['locale' => 'en']])->save();
                    foreach ([
                        \App\Extensions\Module\JobicFreeContent\JobicFreeContent::class => [
                            ['heading_en' => 'Unsaved module text', 'layout' => 'studio'], 'data-free-layout="studio"', '.free-content__media',
                        ],
                        \App\Extensions\Module\JobicTaxonomyList\JobicTaxonomyList::class => [
                            ['layout' => 'chips'], 'data-taxonomy-layout="chips"', '.term-list__items',
                        ],
                    ] as $namespace => [$fields, $markup, $style]) {
                        if (! Extension::whereNamespace($namespace)->exists()) {
                            $this->assertTrue(\JobMetric\Extension\Facades\Extension::install($namespace)->ok);
                        }
                        $module = Extension::whereNamespace($namespace)->sole();
                        $instanceCount = $module->plugins()->count();
                        if ($namespace === \App\Extensions\Module\JobicTaxonomyList\JobicTaxonomyList::class
                            && ! \Illuminate\Support\Facades\Route::has('jobic.taxonomy-list.archive')) {
                            require app_path('Extensions/Module/JobicTaxonomyList/routes/route.php');
                            \Illuminate\Support\Facades\Route::getRoutes()->refreshNameLookups();
                        }
                        $editor = $this->get(route('admin.settings.extensions.plugins.create', $module->id))->assertOk()
                            ->assertSee('data-slideshow-preview-open', false)->assertSee('data-preview-layout', false)
                            ->assertSee('<legend data-plugin-settings-title>Settings</legend>', false);
                        $editor->assertSee('name="heading_en"', false)->assertSee('name="heading_fa"', false);
                        if ($namespace === \App\Extensions\Module\JobicFreeContent\JobicFreeContent::class) {
                            $editor->assertSee('data-file-picker-modal', false)->assertSee('data-fm-upload', false)
                                ->assertSee('data-media-scalar', false)->assertSee('css/plugin-settings-tabs.css')
                                ->assertSeeInOrder(['data-plugin-settings-title', 'data-plugin-tablist',
                                    'aria-controls="plugin-section-tab-content"', 'aria-controls="plugin-section-tab-image"',
                                    'aria-controls="plugin-section-tab-appearance"'], false);
                            $this->assertSame(2, substr_count($editor->getContent(), 'class="crud-plugin-field-group"'));
                        } else {
                            $editor->assertSee('name="term_ids[]"', false)->assertDontSee('data-plugin-tablist', false);
                            $this->assertSame(4, substr_count($editor->getContent(), 'class="crud-plugin-field-group"'));
                        }
                        $response = $this->postJson(route('admin.settings.extensions.plugins.preview', $module->id), [
                            'device' => 'mobile', 'fields' => $fields,
                        ])->assertOk();
                        $this->assertStringContainsString($markup, $response->json('data.html'));
                        $this->assertStringContainsString($style, $response->json('data.html'));
                        $this->assertSame($instanceCount, $module->plugins()->count());
                    }
                    $menuModule = Extension::whereNamespace(JobicMenu::class)->sole();
                    $this->get(route('admin.settings.extensions.plugins.create', $menuModule->id))->assertOk()
                        ->assertDontSee('data-slideshow-preview-open', false)
                        ->assertSee('<legend data-plugin-settings-title>Settings</legend>', false);
                    $this->postJson(route('admin.settings.extensions.plugins.preview', $menuModule->id), ['device' => 'mobile'])
                        ->assertNotFound();
                }
                if ($board) {
                    $this->get(route('admin.posts.kanban.board', ['type' => 'post', 'board' => $board->id]))->assertOk();
                }
                foreach ([
                    ['admin.posts.index', ['type' => 'post']],
                    ['admin.posts.index', ['type' => 'page']],
                    ['admin.posts.index', ['type' => 'banner']],
                    ['admin.taxonomies.index', ['type' => 'menu']],
                    ['admin.settings.themes.index', []],
                    ['admin.settings.layouts.index', []],
                    ['admin.users.index', []],
                    ['admin.roles.index', []],
                ] as [$name, $parameters]) {
                    $this->get(route($name, $parameters))->assertOk();
                }

                return;
            }

            $this->assertFalse(User::query()->where('email', 'demo.editor@example.test')->exists());
            $this->assertSame(0, Post::query()->whereIn('type', ['post', 'page'])->count());
            $this->assertSame(0, Taxonomy::query()->count());
            $starter = Extension::whereNamespace(Rozaneh::class)->sole();
            $assignment = LayoutPage::query()->where('page', 'home')
                ->where('application', app(SiteThemes::class)->key($starter))->sole();
            if ($webInstaller) {
                $this->assertSame(0, $assignment->layout->layoutPlugins()->count());
                $this->assertSame(0, \JobMetric\Media\Models\Media::query()->count());
                $this->get(route('home'))->assertOk()->assertDontSee('starter-slide--banner', false)
                    ->assertDontSee('data-articles-layout', false);

                return;
            }
            $this->assertSame(2, $assignment->layout->layoutPlugins()->count());
            $folder = \JobMetric\Media\Models\Media::query()->where('type', 'c')->where('name', 'Jobic')->sole();
            $this->assertSame(2, \JobMetric\Media\Models\Media::query()->where('parent_id', $folder->id)->count());
            $homepage = $this->get(route('home'))->assertOk()
                ->assertSee('starter-slideshow', false)
                ->assertSee('starter-articles', false)
                ->assertSee('starter-slide--banner', false);
            $this->assertSame(2, substr_count($homepage->getContent(), 'class="starter-slide starter-slide--banner"'));
            $module = Extension::whereNamespace(JobicMenu::class)->sole();
            $this->assertTrue($module->info['multiple']);
            $this->assertSame(['mega', 'cards', 'tree', 'columns', 'directory', 'tiles'], array_keys(app(SiteThemes::class)->menuViews()));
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

            $content = Extension::whereNamespace(JobicStarterArticles::class)->sole();
            $this->assertTrue($content->info['multiple']);
            $contentInstance = $assignment->layout->layoutPlugins()->where('position', 'content')
                ->whereIn('plugin_id', $content->plugins()->select('id'))->sole()->plugin;
            $contentRoute = route('admin.settings.extensions.plugins.update', [$content->id, $contentInstance->id]);
            $this->get(route('admin.settings.extensions.plugins.edit', [$content->id, $contentInstance->id]))
                ->assertOk()->assertSee('data-slideshow-preview-open', false)->assertSee('<dialog class="crud-dialog slideshow-preview-dialog"', false)
                ->assertSee('data-preview-layout', false)->assertSee('data-icon-picker-group="content"', false)
                ->assertSee('type="color"', false)
                ->assertSeeInOrder(['id="plugin-heading_en"', 'id="plugin-intro_en"', 'id="plugin-heading_fa"', 'id="plugin-intro_fa"'], false)
                ->assertDontSee('data-articles-preview', false);
            $this->assertGreaterThan(3500, count(\App\CustomFields\IconPicker\IconPicker::icons()));
            $previewRoute = route('admin.settings.extensions.plugins.preview', $content->id);
            $preview = $this->postJson($previewRoute, ['device' => 'mobile', 'fields' => [
                'layout' => 'rozaneh-cover', 'heading_icon' => 'tabler-filled-heart:#2563eb', 'show_samples' => '1',
                'heading_en' => 'Unsaved heading', 'intro_en' => 'Unsaved introduction',
            ]])->assertOk()->json('data.html');
            $this->assertStringContainsString('data-articles-layout="rozaneh-cover"', $preview);
            $this->assertStringContainsString('css/site-articles.css', $preview);
            $this->assertStringContainsString('starter-articles__heading', $preview);
            $this->assertStringContainsString('Unsaved heading', $preview);
            preg_match('/<header class="starter-articles__header">(.*?)<\/header>/s', $preview, $previewHeader);
            $this->assertSame('Unsaved heading Unsaved introduction', trim(preg_replace('/\s+/', ' ', strip_tags($previewHeader[1] ?? ''))));
            $this->assertStringNotContainsString('class="starter-articles__sample"', $preview);
            $this->assertStringContainsString('width="28"', $preview);
            $this->assertStringContainsString('data-icon="tabler-filled-heart"', $preview);
            $this->assertStringContainsString('style="color: #2563eb"', $preview);
            $this->assertStringContainsString('data-heading-icon', $preview);
            $this->assertNotSame('tabler-filled-heart:#2563eb', $contentInstance->fresh()->fields['heading_icon'] ?? null);
            $this->postJson($previewRoute, ['device' => 'desktop', 'fields' => ['heading_icon' => 'lucide-book-open:red']])
                ->assertUnprocessable()->assertJsonValidationErrors('fields.heading_icon');
            $contentSettings = [
                '_version' => app(Extensions::class)->pluginVersion($contentInstance),
                'name' => $contentInstance->name,
                'status' => 1,
            ];
            $publication = app(PostLifecycle::class);
            $selection = [];
            foreach (['post' => 'Public post', 'page' => 'Public page'] as $type => $title) {
                $post = Post::create(['type' => $type, 'status' => 'draft']);
                $stream = $publication->saveDraft($post, PostPublicationStream::SHARED, [
                    'languages' => [
                        'en' => ['title' => $title, 'excerpt' => 'Public excerpt'],
                        'fa' => ['title' => $type === 'post' ? 'نوشته عمومی' : 'صفحه عمومی'],
                    ],
                ]);
                $publication->publish($post, PostPublicationStream::SHARED, $stream->draft_revision_id);
                $selection[] = $post->id;
            }
            $draft = Post::create(['type' => 'page', 'status' => 'draft']);
            $draft->translations()->create(['locale' => 'en', 'field' => 'title', 'value' => 'Private draft']);
            $latest = app(JobicStarterArticles::class)->handle([
                'source' => 'latest_pages', 'layout' => 'table', 'limit' => '3',
                'show_date' => '1', 'show_heading' => '0', 'intro_en' => 'Read our pages',
            ]);
            $this->assertStringContainsString('<table>', $latest);
            $this->assertStringContainsString('<time ', $latest);
            $this->assertStringContainsString('Read our pages', $latest);
            $this->assertStringContainsString('Public page', $latest);
            $this->assertStringNotContainsString('starter-articles__heading', $latest);
            $this->assertStringNotContainsString('Public post', $latest);
            $this->assertStringNotContainsString('Private draft', $latest);
            $defaultHeading = app(JobicStarterArticles::class)->handle(['source' => 'latest_pages', 'heading_en' => '']);
            $this->assertStringContainsString(__('site.content_module.heading_default'), $defaultHeading);
            $this->postJson($contentRoute, $contentSettings + ['fields' => ['content_ids' => [0]]])
                ->assertUnprocessable()->assertJsonValidationErrors('fields.content_ids');
            $savedContent = $this->postJson($contentRoute, $contentSettings + ['fields' => [
                'content_ids' => [...$selection, $draft->id],
                'heading_en' => 'Picked content',
                'intro_en' => 'A short introduction',
                'heading_fa' => 'انتخاب‌های ما',
                'layout' => 'list',
                'heading_icon' => 'book-open',
                'show_excerpt' => '0',
            ]])->assertOk();
            $this->withSession(['site_locale' => 'en'])->get(route('home'))->assertOk()
                ->assertSeeInOrder(['Picked content', 'A short introduction', 'starter-articles__grid--list', 'Public post', 'Public page'], false)
                ->assertSee('width="28"', false)
                ->assertDontSee('Public excerpt')->assertDontSee('Private draft')->assertDontSee('انتخاب‌های ما');
            $this->withSession(['site_locale' => 'fa'])->get(route('home'))->assertOk()
                ->assertSeeInOrder(['انتخاب‌های ما', 'نوشته عمومی', 'صفحه عمومی'])
                ->assertDontSee('Picked content');
            $contentSettings['_version'] = $savedContent->json('data.version');
            $clearedContent = $this->postJson($contentRoute, $contentSettings + ['fields' => [
                'content_ids' => '', 'heading_en' => '', 'show_samples' => '1',
            ]])
                ->assertOk();
            $this->withSession(['site_locale' => 'en'])->get(route('home'))->assertOk()
                ->assertSee('Sample articles')->assertSee('Plan your homepage')
                ->assertDontSee('Public post')->assertDontSee('انتخاب‌های ما');
            $contentSettings['_version'] = $clearedContent->json('data.version');
            $this->postJson($contentRoute, $contentSettings + ['fields' => ['show_samples' => '0']])->assertOk();
            $this->get(route('home'))->assertOk()->assertDontSee('starter-articles', false);
            $this->withSession(['site_locale' => null]);

            $this->postJson(route('admin.settings.extensions.plugins.store', $content->id), [
                'name' => 'Additional articles',
                'status' => 1,
                'fields' => ['heading_en' => 'A second articles instance', 'show_samples' => '1'],
            ])->assertOk();
            $extra = $content->plugins()->where('name', 'Additional articles')->sole();
            $this->assertNotSame($contentInstance->id, $extra->id);
            $this->assertSame('0', (string) $contentInstance->refresh()->fields['show_samples']);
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
                ->assertOk()->assertSee('منوی اصلی')
                ->assertSee('منوی هدر')->assertSee('plugin-main_menu_plugin_id', false)
                ->assertDontSee('plugin-main_menu_id', false)
                ->assertSee('plugin-show_language_switcher', false)
                ->assertDontSee('extensions.active')->assertDontSee('extensions.inactive')
                ->assertDontSee('site.language_switcher_on')->assertDontSee('site.language_switcher_off');
            $instance->update(['fields' => ['main_menu_id' => $headerMenu->id]]);
            $migration = require database_path('migrations/2026_12_03_000001_unify_rozaneh_header_menu.php');
            $migration->up();
            $instance->refresh();
            $migratedMenu = $module->plugins()->findOrFail($instance->fields['main_menu_plugin_id']);
            $this->assertSame($headerMenu->id, $migratedMenu->fields['menu_id']);
            $this->assertArrayNotHasKey('main_menu_id', $instance->fields->getArrayCopy());
            $migration->up();
            $this->assertSame($migratedMenu->id, $instance->refresh()->fields['main_menu_plugin_id']);
            $this->get(route('home'))->assertOk()
                ->assertSeeInOrder(['class="site-header-menu"', 'Header link', '</header>', 'site-menu--mega'], false);

            $settings['_version'] = app(Extensions::class)->pluginVersion($instance);
            $headerInstance = $module->plugins()->create([
                'name' => 'Header instance', 'status' => true,
                'fields' => [
                    'menu_id' => $headerMenu->id, 'menu_view' => 'columns', 'orientation' => 'vertical',
                    'alignment' => 'center', 'show_title' => 'show', 'depth' => '1', 'density' => 'compact',
                    'submenu_trigger' => 'hover', 'indicators' => '0',
                ],
            ]);
            $this->postJson($route, $settings + ['fields' => ['main_menu_plugin_id' => $instance->id]])
                ->assertUnprocessable()->assertJsonValidationErrors('fields.main_menu_plugin_id');
            $saved = $this->postJson($route, $settings + ['fields' => ['main_menu_plugin_id' => $headerInstance->id]])->assertOk();
            $this->get(route('home'))->assertOk()->assertSeeInOrder([
                'data-menu-mode="columns"', 'data-menu-density="compact"', 'data-menu-trigger="hover"',
                'data-menu-no-indicators', 'data-menu-alignment="center"', 'data-menu-vertical',
                'class="site-header-menu"', 'Header navigation', 'Header link', '</header>',
            ], false);
            $headerInstance->forceFill(['status' => false])->save();
            $this->get(route('home'))->assertOk()->assertDontSee('class="site-header-menu"', false);

            $settings['_version'] = $saved->json('data.version');
            $saved = $this->postJson($route, $settings + ['fields' => [
                'main_menu_plugin_id' => null, 'show_language_switcher' => '0',
            ]])->assertOk();
            $this->get(route('home'))->assertOk()->assertDontSee('class="site-header-menu"', false)
                ->assertDontSee('data-site-language-options', false);

            $settings['_version'] = $saved->json('data.version');
            $this->postJson($route, $settings + ['fields' => ['show_language_switcher' => '1']])->assertOk();
            $this->get(route('home'))->assertOk()
                ->assertSeeInOrder(['data-site-account', 'data-site-language-options', 'data-site-signout'], false)
                ->assertDontSee('data-site-guest-language', false);

            $events = [];
            Hooks::addAction('jobic.site.language.saving', function (array $context) use (&$events): void {
                if ($context['locale'] === 'en') {
                    throw \Illuminate\Validation\ValidationException::withMessages(['locale' => 'Veto']);
                }

                $events[] = ['saving', $context, session('site_locale')];
            });
            Hooks::addAction('jobic.site.language.saved', function (array $context) use (&$events): void {
                $events[] = ['saved', $context, session('site_locale')];
            });
            $this->withSession(['auth_locale' => 'en'])->post(route('site.language'), ['locale' => 'fa', 'extra' => 'excluded'])
                ->assertRedirect(route('home'))->assertSessionHas('site_locale', 'fa')->assertSessionHas('auth_locale', 'en');
            $this->get(route('home'))->assertOk()->assertSee('lang="fa"', false)->assertSee('dir="rtl"', false);
            $this->postJson(route('site.language'), ['locale' => 'invalid'])->assertUnprocessable();
            $this->postJson(route('site.language'), ['locale' => 'en'])->assertUnprocessable()->assertSessionHas('site_locale', 'fa');
            $this->assertSame([['saving', ['locale' => 'fa'], null], ['saved', ['locale' => 'fa'], 'fa']], $events);
        } finally {
            DB::setDefaultConnection('sqlite');
            DB::purge('installation');
            // SQLite cannot drop the self-referencing media table while folders have children.
            \JobMetric\Media\Models\Media::withTrashed()->whereNotNull('parent_id')->update(['parent_id' => null]);
            $this->app->useStoragePath($originalStorage);
            File::deleteDirectory($testStorage);
        }
    }

    public static function installationPaths(): array
    {
        return [
            'fresh seed' => [false],
            'web installer' => [true],
            'fresh seed with test data' => [false, true],
            'web installer with test data' => [true, true],
        ];
    }
}
