<?php

declare(strict_types=1);

namespace Tests\Feature\Posts;

use App\Extensions\Module\JobicSlideshow\JobicSlideshow;
use App\Models\User;
use App\Support\GalleryItemForms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use JobMetric\Post\Models\Post;
use Tests\TestCase;

class BannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_slideshow_instance_saves_and_reopens_the_selected_banner(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create());
        $previous = Post::query()->create(['type' => 'banner', 'status' => 'draft']);
        $banner = Post::query()->create(['type' => 'banner', 'status' => 'draft']);
        $extension = \JobMetric\Extension\Models\Extension::query()->create([
            'extension' => 'Module', 'name' => 'JobicSlideshow',
            'namespace' => JobicSlideshow::class, 'info' => ['multiple' => JobicSlideshow::multiple()],
        ]);
        $plugin = $extension->plugins()->create([
            'name' => 'Slideshow', 'status' => true, 'fields' => ['banner_id' => (string) $previous->id],
        ]);
        $service = app(\App\Services\Extensions\Extensions::class);
        $this->post(route('admin.settings.extensions.plugins.update', [$extension->id, $plugin->id]), [
            'name' => $plugin->name,
            'status' => '1',
            '_version' => $service->pluginVersion($plugin->fresh()),
            'fields' => ['banner_id' => (string) $banner->id],
        ], ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $this->assertSame((string) $banner->id, (string) $plugin->fresh()->fields['banner_id']);
        $editor = $this->get(route('admin.settings.extensions.plugins.edit', [$extension->id, $plugin->id]))
            ->assertOk()->assertSee('value="'.$banner->id.'" selected', false);
        $title = __('extensions.plugin_edit_title', ['extension' => __('site.extensions.slideshow')]);
        $editor->assertSee('<h1>'.e($title).'</h1>', false)->assertSee('<title>'.e($title), false);
        $this->assertSame(1, substr_count($editor->getContent(), 'crud-plugin-section'));
        $editor->assertSee('<legend data-plugin-settings-title>'.e(__('admin.settings')).'</legend>', false);
        $this->assertSame(5, substr_count($editor->getContent(), 'crud-plugin-field-group'));
        $editor->assertDontSee('data-plugin-tablist', false);
        $editor->assertSeeInOrder(['plugin-banner_id', 'plugin-carousel_autoplay', 'plugin-carousel_effect', 'plugin-carousel_controls_style'], false);

        $this->postJson(route('admin.settings.extensions.plugins.store', [$extension->id]), [
            'name' => 'Second slideshow',
            'status' => '1',
            'fields' => [
                'banner_id' => (string) $previous->id,
                'carousel_dots' => '1',
                'carousel_autoplay' => '5',
                'carousel_timer' => 'hourglass_timer',
                'carousel_effect' => 'soft_focus',
                'carousel_controls_style' => 'dial',
                'carousel_controls_position' => 'top_end',
                'carousel_controls_color' => 'ivory',
                'carousel_direction' => 'backward',
                'carousel_fade_speed' => 'slow',
                'carousel_pause_hover' => '0',
            ],
        ])->assertOk();
        $this->assertSame(2, $extension->plugins()->count());
        $fields = $extension->plugins()->latest('id')->firstOrFail()->fields;
        $this->assertSame('5', (string) $fields['carousel_autoplay']);
        $this->assertSame('hourglass_timer', $fields['carousel_timer']);
        $this->assertSame('soft_focus', $fields['carousel_effect']);
        $this->assertSame('dial', $fields['carousel_controls_style']);
        $this->assertSame('top_end', $fields['carousel_controls_position']);
        $this->assertSame('ivory', $fields['carousel_controls_color']);
        $this->assertSame('backward', $fields['carousel_direction']);
        $this->assertSame('slow', $fields['carousel_fade_speed']);
        $this->assertSame('0', (string) $fields['carousel_pause_hover']);
        $this->assertSame((string) $banner->id, (string) $plugin->fresh()->fields['banner_id']);
    }

    public function test_list_image_column_requires_a_featured_image_collection(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create());
        $this->get(route('admin.posts.index', ['type' => 'banner']))
            ->assertOk()->assertDontSee('data-column="media"', false);
        $this->get(route('admin.posts.index', ['type' => 'post']))
            ->assertOk()->assertSee('data-column="media"', false);
    }

    public function test_banner_status_allowlist_applies_to_options_and_save_validation(): void
    {
        $workflow = app(\App\Services\Posts\PostWorkflow::class);
        $banner = new Post(['type' => 'banner']);
        $this->assertSame(['draft', 'publish', 'disabled'], array_keys($workflow->allStatusOptions($banner, 'en')));
        $this->assertContains('archive', $workflow->availableStatuses(new Post(['type' => 'page'])));

        $this->actingAs(User::factory()->create())->postJson(
            route('admin.posts.store', ['type' => 'banner']).'?locale=en',
            ['status' => 'pending', 'translation' => ['en' => ['title' => 'Banner']]],
        )->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_banner_status_is_changed_directly_and_workflow_routes_are_disabled(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create());
        $this->get(route('admin.posts.workflow.index', ['type' => 'banner']))->assertNotFound();
        $this->postJson(route('admin.posts.workflow.save', ['type' => 'banner']))->assertNotFound();

        $banner = Post::query()->create(['type' => 'banner', 'status' => 'draft']);
        $this->postJson(route('admin.posts.bulk', ['type' => 'banner']), [
            'operation' => 'deactivate',
            'ids' => [$banner->id],
        ])->assertOk();

        $this->assertSame('disabled', $banner->fresh()->status);
        $this->postJson(route('admin.posts.lifecycle.command', ['type' => 'banner', 'post' => $banner->id]))
            ->assertNotFound();
    }

    public function test_banner_captions_are_validated_and_rendered_from_the_published_banner(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create());
        $this->get(route('admin.posts.create', ['type' => 'banner']))
            ->assertOk()
            ->assertSee('data-media-item-dialog', false)
            ->assertDontSee('media_selection[base]', false);
        $this->get(route('admin.posts.create', ['type' => 'post']))
            ->assertOk()->assertDontSee('data-media-item-dialog', false);

        $id = $this->postJson(route('admin.media-manager.upload'), [
            'file' => UploadedFile::fake()->image('banner-slide.png'),
        ])->assertCreated()->json('data.id');
        $secondId = $this->postJson(route('admin.media-manager.upload'), [
            'file' => UploadedFile::fake()->image('second-banner-slide.png', 120, 80),
        ])->assertCreated()->json('data.id');
        $url = route('admin.posts.store', ['type' => 'banner']).'?locale=en';
        $payload = [
            'status' => 'draft',
            'translation' => ['en' => ['title' => 'Homepage banner']],
            'media_selection' => ['gallery' => json_encode([$id, $secondId])],
        ];
        $this->postJson($url, $payload + [
            'media_item_metadata' => ['gallery' => [$id => ['title' => str_repeat('a', 256)]]],
        ])->assertUnprocessable()->assertJsonValidationErrors("media_item_metadata.gallery.$id.title");
        $result = $this->postJson($url, $payload + [
            'media_item_metadata' => ['gallery' => [$id => [
                'title' => 'Published caption', 'description' => 'Slide text', 'alt' => 'Descriptive alternative',
                'url' => 'https://example.test/story', 'button_label' => 'Read more', 'focus' => 'top',
                'mobile_image_id' => $secondId, 'duration' => 9,
            ]]],
        ])->assertOk();

        $banner = Post::findOrFail($result->json('data.id'));
        $this->assertSame('Published caption', $banner->getMetadata(GalleryItemForms::METADATA_KEY)['gallery'][$id]['title']);
        $this->assertNull(app(JobicSlideshow::class)->handle(['banner_id' => $banner->id]));
        $this->postJson(route('admin.posts.bulk', ['type' => 'banner']), [
            'operation' => 'activate',
            'ids' => [$banner->id],
        ])->assertOk();
        $this->app->setLocale('en');
        $html = app(JobicSlideshow::class)->handle(['banner_id' => $banner->id]) ?? '';
        $this->assertStringContainsString('Published caption', $html);
        $this->assertStringContainsString('alt="Descriptive alternative"', $html);
        $this->assertStringContainsString('>Read more</a>', $html);
        $this->assertStringContainsString('data-slide-focus="top" data-slide-duration="9"', $html);
        $this->assertStringContainsString('<source media="(max-width: 42rem)"', $html);
        $this->assertStringContainsString('data-carousel-next', $html);
        $this->assertSame(2, substr_count($html, '<img '));
        $custom = app(JobicSlideshow::class)->handle([
            'banner_id' => $banner->id, 'carousel_loop' => '1', 'carousel_arrows' => '0',
            'carousel_dots' => '1', 'carousel_captions' => '0', 'carousel_autoplay' => '5',
        ]) ?? '';
        $this->assertStringContainsString('data-loop="1" data-interval="5"', $custom);
        $this->assertSame(2, substr_count($custom, 'data-carousel-dot='));
        $this->assertStringNotContainsString('data-carousel-next', $custom);
        $this->assertStringNotContainsString('<h2>Published caption</h2>', $custom);
        $this->assertStringNotContainsString('<p>Slide text</p>', $custom);
        $this->assertStringContainsString('>Read more</a>', $custom);
        $thumbnails = app(JobicSlideshow::class)->handle([
            'banner_id' => $banner->id, 'carousel_dots' => '1', 'carousel_controls_style' => 'thumbnails',
        ]) ?? '';
        $this->assertSame(2, substr_count($thumbnails, 'width="160" height="96"'));
        $meter = app(JobicSlideshow::class)->handle([
            'banner_id' => $banner->id, 'carousel_dots' => '1', 'carousel_controls_style' => 'meter',
        ]) ?? '';
        $this->assertStringContainsString('data-carousel-meter max="2" value="1"', $meter);
        $timer = app(JobicSlideshow::class)->handle([
            'banner_id' => $banner->id, 'carousel_autoplay' => '5', 'carousel_timer' => 'ring',
        ]) ?? '';
        $this->assertStringContainsString('starter-carousel-timer--ring', $timer);
        $this->assertLessThan(strpos($timer, 'data-carousel-controls'), strpos($timer, 'data-carousel-timer'));
        $this->assertStringNotContainsString('data-carousel-timer', $html);
        $mobile = $this->postJson($url, [
            'status' => 'draft',
            'translation' => ['en' => ['title' => 'Mobile banner']],
            'media_selection' => ['gallery' => json_encode([$secondId])],
            'media_item_metadata' => ['gallery' => [$secondId => ['alt' => 'Mobile-only slide']]],
        ])->assertOk()->json('data.id');
        $this->postJson(route('admin.posts.bulk', ['type' => 'banner']), [
            'operation' => 'activate', 'ids' => [$mobile],
        ])->assertOk();
        $responsive = app(JobicSlideshow::class)->handle(['banner_id' => $banner->id, 'mobile_banner_id' => $mobile]) ?? '';
        $this->assertStringContainsString('data-carousel-device="desktop"', $responsive);
        $this->assertStringContainsString('data-carousel-device="mobile"', $responsive);

        $extension = \JobMetric\Extension\Models\Extension::firstOrCreate(['namespace' => JobicSlideshow::class], [
            'extension' => 'Module', 'name' => 'JobicSlideshow', 'info' => ['multiple' => true],
        ]);
        $preview = $this->postJson(route('admin.settings.extensions.plugins.preview', $extension->id), [
            'device' => 'mobile', 'fields' => ['banner_id' => $banner->id, 'mobile_banner_id' => $mobile, 'carousel_fit' => 'contain'],
        ])->assertOk()->json('data.html');
        $this->assertStringContainsString('Mobile-only slide', $preview);
        $this->assertStringNotContainsString('Descriptive alternative', $preview);

        $this->actingAs(User::factory()->create(['ui_preferences' => ['locale' => 'fa']]));
        $rtlPreview = $this->postJson(route('admin.settings.extensions.plugins.preview', $extension->id), [
            'device' => 'mobile', 'fields' => ['banner_id' => $banner->id, 'mobile_banner_id' => $mobile],
        ])->assertOk()->json('data.html');
        $this->assertStringContainsString('PreviewIRANSans', $rtlPreview);
        $this->assertStringContainsString(route('site.preview-font', ['weight' => 'bold']), $rtlPreview);
        $this->get(route('site.preview-font', ['weight' => 'bold']), ['Origin' => 'null'])
            ->assertOk()->assertHeader('Access-Control-Allow-Origin', '*')->assertHeader('Content-Type', 'font/woff2');
        $this->get(route('site.preview-font', ['weight' => 'unknown']))->assertNotFound();

        $this->app->setLocale('fa');
        $this->assertStringContainsString('Published caption', app(JobicSlideshow::class)->handle(['banner_id' => $banner->id]) ?? '');
    }
}
