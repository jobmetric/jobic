<?php

declare(strict_types=1);

namespace Tests\Feature\Layouts;

use App\Extensions\Module\JobicFreeContent\JobicFreeContent;
use App\Extensions\Module\JobicTaxonomyList\JobicTaxonomyList;
use App\Models\User;
use App\Services\Posts\Posts;
use App\Support\Extensions\ModuleForms;
use App\Support\Extensions\Runtime;
use Database\Seeders\Demo\DemoTaxonomiesSeeder;
use Database\Seeders\SamplePagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use JobMetric\Form\Http\Requests\FormBuilderRequest;
use Tests\TestCase;

class EditorialModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_content_renders_each_layout_and_supports_an_image_without_text(): void
    {
        app()->setLocale('en');
        Storage::fake(config('media.collections.public.disk'));
        $image = app(SamplePagesSeeder::class)->cover('about-us');
        $module = app(JobicFreeContent::class);
        $this->assertNull($module->handle());
        $this->assertStringContainsString('free-content--image-only', $module->handle(['image_id' => $image->id]));
        $this->assertStringNotContainsString('free-content__copy', $module->handle(['image_id' => $image->id]));
        $this->assertNull($module->handle(['button_en' => 'Open', 'link_en' => '//outside.test']));
        $rules = (new FormBuilderRequest($module->form()))->rules();
        $this->assertArrayHasKey('image_id', $rules);
        $this->assertArrayHasKey('body_fa', $rules);
        $this->assertTrue(validator(['link_en' => '/blog', 'image_id' => $image->id], $rules)->passes());
        $this->assertTrue(validator(['link_en' => '/\\outside.test'], $rules)->fails());
        $field = collect($module->form()->getAllCustomFields())->first(fn ($field) => $field->params['name'] === 'body_fa');
        $this->assertStringContainsString('<textarea', $field->toHtml('Example')['body']);
        $this->actingAs(User::factory()->create());
        $picker = collect($module->form()->getAllCustomFields())->first(fn ($field) => $field->params['name'] === 'image_id');
        $pickerHtml = $picker->toHtml((string) $image->id)['body'];
        $this->assertStringContainsString('data-media-open', $pickerHtml);
        $this->assertStringContainsString('name="image_id"', $pickerHtml);

        foreach ($this->layouts(JobicFreeContent::class) as $layout) {
            $html = $module->handle(['layout' => $layout, 'heading_en' => 'Heading', 'image_id' => $image->id, 'placement' => 'overlay']);
            $this->assertStringContainsString('data-free-layout="'.$layout.'"', $html);
            $this->assertStringContainsString('free-placement--overlay', $html);
        }
    }

    public function test_taxonomy_layouts_filter_terms_and_open_the_filtered_blog(): void
    {
        app()->setLocale('en');
        $taxonomies = app(DemoTaxonomiesSeeder::class);
        $category = $taxonomies->ensure('category', 'editorial-category', 'طراحی', 'Design', 'editorial-design');
        $other = $taxonomies->ensure('category', 'other-category', 'خبر', 'News', 'editorial-news');
        $tag = $taxonomies->ensure('tag', 'editorial-tag', 'دیجیتال', 'Digital', 'editorial-digital');
        $actor = User::factory()->create();
        app(Posts::class)->save('post', [
            'status' => 'publish', 'slug' => 'editorial-post', 'translation' => ['en' => ['title' => 'Design story']],
            'taxonomies' => ['categories' => [$category->id], 'tags' => [$tag->id]],
        ], null, $actor);
        app(Posts::class)->save('post', [
            'status' => 'publish', 'slug' => 'unrelated-post', 'translation' => ['en' => ['title' => 'Other story']],
            'taxonomies' => ['categories' => [$other->id]],
        ], null, $actor);

        $settings = ['source' => 'manual', 'types' => 'all', 'term_ids' => [$tag->id, $category->id], 'show_count' => '1'];
        $module = app(JobicTaxonomyList::class);
        $this->partialMock(Runtime::class, fn ($runtime) => $runtime
            ->shouldReceive('active')->with(JobicTaxonomyList::class)->andReturnTrue());
        if (! \Illuminate\Support\Facades\Route::has('jobic.taxonomy-list.archive')) {
            require __DIR__.'/routes/route.php';
            \Illuminate\Support\Facades\Route::getRoutes()->refreshNameLookups();
        }
        foreach ($this->layouts(JobicTaxonomyList::class) as $layout) {
            $html = $module->handle($settings + ['layout' => $layout]);
            $this->assertStringContainsString('data-taxonomy-layout="'.$layout.'"', $html);
            $this->assertStringContainsString('Digital', $html);
            $this->assertStringContainsString('1 article', $html);
            $this->assertStringNotContainsString('News', $html);
        }

        $taxonomies->ensure('category', 'design-tools', 'Design tools', 'Design tools', 'design-tools', $category->id);
        $category->setTranslation('en', 'meta_description', 'Guides to editorial design.');
        $this->withSession(['site_locale' => 'en'])->get(route('jobic.taxonomy-list.archive', ['type' => 'category', 'slug' => 'editorial-design']))
            ->assertOk()->assertSee('topic-category__hero')->assertSee('Guides to editorial design.')
            ->assertSee('Design tools')->assertSee('Popular tags')->assertSee('/topics/tag/editorial-digital')
            ->assertSee('Design story')->assertDontSee('Other story');
        $this->get('/blog?category=editorial-design')->assertOk()
            ->assertSee('Design story')->assertDontSee('Other story');
        $this->get('/blog?category=editorial-news')->assertOk()
            ->assertSee('Other story')->assertDontSee('Design story');
        $this->get(route('jobic.taxonomy-list.archive', ['type' => 'tag', 'slug' => 'editorial-digital']))
            ->assertOk()->assertSee('class="topic-tag__hero"', false)
            ->assertSee('Articles tagged with Digital')->assertSee('Design story')->assertDontSee('Other story')
            ->assertSee('Explore categories')->assertSee('editorial-design')->assertDontSee('editorial-news');
        $this->get(route('jobic.taxonomy-list.archive', ['type' => 'tag', 'slug' => 'editorial-digital', 'page' => 2]))
            ->assertNotFound();
        for ($number = 1; $number <= 6; $number++) {
            $this->assertTrue(app(Posts::class)->save('post', [
                'status' => 'publish', 'slug' => 'tagged-story-'.$number,
                'translation' => ['en' => ['title' => 'Tagged story '.$number]],
                'taxonomies' => ['categories' => [$category->id], 'tags' => [$tag->id]],
            ], null, $actor)->ok);
        }
        $this->get('/topics/tag/editorial-digital')->assertOk()->assertSee('page=2#tag-articles', false);
        $secondPage = $this->get('/topics/tag/editorial-digital?page=2')->assertOk()
            ->assertSee('7 articles')->assertSee('Design story')->assertDontSee('Other story');
        $this->assertSame(1, substr_count($secondPage->getContent(), 'class="blog-index__card"'));
        $this->get('/topics/category/editorial-design')->assertOk()->assertSee('page=2#category-articles', false);
        $this->get('/topics/category/editorial-design?page=2')->assertOk()->assertSee('7 articles')->assertSee('Design story')
            ->assertDontSee('Other story');
    }

    private function layouts(string $module): array
    {
        $sections = app(ModuleForms::class)->definition($module)['sections'];
        $field = collect($sections)->flatMap(fn ($section) => [
            ...($section['fields'] ?? []),
            ...collect($section['groups'] ?? [])->flatMap(fn ($group) => $group['fields'])->all(),
        ])->firstWhere('name', 'layout');
        $this->assertCount(31, $field['options']);

        return array_keys($field['options']);
    }
}
