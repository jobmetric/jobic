<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Extensions\Module\JobicFreeContent\JobicFreeContent;
use App\Extensions\Module\JobicStarterArticles\JobicStarterArticles;
use App\Extensions\Module\JobicTaxonomyList\JobicTaxonomyList;
use App\Extensions\Theme\Rozaneh\Rozaneh;
use App\Support\Layouts\SiteThemes;
use Database\Seeders\BlogLayoutSeeder;
use Database\Seeders\SamplePagesSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use JobMetric\Extension\Facades\Extension as ExtensionService;
use JobMetric\Extension\Models\Extension;
use JobMetric\Layout\Models\Layout;
use JobMetric\Layout\Models\LayoutPage;
use JobMetric\Post\Models\Post;
use RuntimeException;

/** Populate the digital demo blog using ordinary module instances and placements. */
final class BlogEditorialSeeder extends Seeder
{
    public function run(SiteThemes $themes, SamplePagesSeeder $media): void
    {
        $theme = $themes->active();
        if ($theme?->namespace !== Rozaneh::class) {
            return;
        }

        $ids = Post::query()->where('type', 'post')->published()
            ->whereHas('metas', fn ($meta) => $meta->where('key', DemoPostsSeeder::MARKER)
                ->whereIn('value', DigitalEditorialSeeder::SLUGS))
            ->latest('id')->limit(3)->pluck('id')->all();
        if ($ids === []) {
            return;
        }

        $this->call(BlogLayoutSeeder::class);
        $layout = LayoutPage::query()->where('application', $themes->key($theme))
            ->where('page', 'blog')->firstOrFail()->layout;
        $articles = $this->installed(JobicStarterArticles::class);
        $topics = $this->installed(JobicTaxonomyList::class);
        $banner = $this->installed(JobicFreeContent::class);

        DB::transaction(function () use ($layout, $articles, $topics, $banner, $ids, $media): void {
            $layout = Layout::query()->lockForUpdate()->findOrFail($layout->id);
            $this->place($layout, $articles, 'blog_featured', 'Weekly picks', [
                'layout' => 'weekly', 'source' => 'manual', 'content_ids' => $ids, 'limit' => '3',
                'show_samples' => '0', 'show_image' => '1', 'show_date' => '1',
                ...$this->localized(['heading' => 'weekly', 'intro' => 'weekly_intro']),
            ]);
            $this->place($layout, $topics, 'blog_topics', 'Explore topics', [
                'layout' => 'postcards', 'types' => 'all', 'source' => 'all',
                'hide_empty' => '1', 'show_count' => '1', 'show_image' => '1',
                ...$this->localized(['heading' => 'categories', 'body' => 'topic_intro']),
            ]);
            $this->place($layout, $banner, 'blog_end', 'Editorial invitation', [
                'layout' => 'editorial-banner',
                'link_en' => '/blog#latest-articles', 'link_fa' => '/blog#latest-articles',
                ...$this->localized(['heading' => 'banner', 'body' => 'banner_body', 'button' => 'banner_button']),
            ]);

            foreach ([
                ['category', 'digital-life-and-work', 'a-calmer-digital-workspace'],
                ['tag', 'digital-products', 'designing-accessible-products'],
                ['tag', 'digital-work-practices', 'digital-notes-that-last'],
            ] as [$type, $key, $cover]) {
                $term = DemoTaxonomiesSeeder::find($type, $key);
                if ($term && ! $term->files()->wherePivotIn('collection', ['base', 'seo_image'])->exists()) {
                    $term->files()->attach($media->cover($cover)->id, ['collection' => 'seo_image', 'created_at' => now()]);
                }
            }
        });
    }

    /** Load or install a bundled CMS module before creating its instance. */
    private function installed(string $namespace): Extension
    {
        $existing = Extension::whereNamespace($namespace)->first();
        if ($existing !== null) {
            return $existing;
        }
        if (! ExtensionService::install($namespace)->ok) {
            throw new RuntimeException('Could not install bundled blog module: '.$namespace);
        }

        return Extension::whereNamespace($namespace)->firstOrFail();
    }

    /** Populate an empty blog position without overwriting an existing placement. */
    private function place(Layout $layout, Extension $extension, string $position, string $name, array $fields): void
    {
        if ($layout->layoutPlugins()->where('position', $position)->exists()) {
            return;
        }
        $plugin = $extension->plugins()->firstOrCreate(['name' => $name], ['status' => true, 'fields' => $fields]);
        $layout->layoutPlugins()->create(['plugin_id' => $plugin->id, 'position' => $position, 'ordering' => 0]);
    }

    /** Resolve field values for both languages of the sample site. */
    private function localized(array $labels): array
    {
        $values = [];
        foreach (['en', 'fa'] as $locale) {
            foreach ($labels as $field => $label) {
                $values[$field.'_'.$locale] = __('site.blog.'.$label, [], $locale);
            }
        }

        return $values;
    }
}
