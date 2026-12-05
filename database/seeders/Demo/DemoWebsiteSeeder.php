<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Extensions\Module\JobicMenu\JobicMenu;
use App\Extensions\Module\JobicSlideshow\JobicSlideshow;
use App\Extensions\Module\JobicStarterArticles\JobicStarterArticles;
use App\Extensions\Theme\Rozaneh\Rozaneh;
use App\Support\Layouts\SiteThemes;
use Database\Seeders\FlatThemeSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use JobMetric\Extension\Models\Extension;
use JobMetric\Layout\Models\LayoutPage;
use JobMetric\Post\Models\Post;

/** Connect the fresh installation's homepage to the test menu and bilingual content. */
final class DemoWebsiteSeeder extends Seeder
{
    public function run(SiteThemes $themes, bool $digitalProfile = false): void
    {
        $theme = Extension::whereNamespace(Rozaneh::class)->first();
        if ($theme === null) {
            return;
        }

        if (! $digitalProfile) {
            $this->call(FlatThemeSeeder::class);
        }

        DB::transaction(function () use ($theme, $themes, $digitalProfile): void {
            $menu = DemoTaxonomiesSeeder::find('menu', 'main-menu');
            $header = $theme->plugins()->lockForUpdate()->first();
            if ($menu === null || $header === null) {
                return;
            }

            $module = Extension::whereNamespace(JobicMenu::class)->firstOrFail();
            $instance = $module->plugins()->firstOrCreate(['name' => 'Jobic demo header menu'], [
                'status' => true,
                'fields' => ['menu_id' => $menu->id, 'menu_view' => $digitalProfile ? null : 'mega'],
            ]);
            $fields = $header->fields?->getArrayCopy() ?? [];
            if (empty($fields['main_menu_plugin_id'])) {
                $header->update(['fields' => array_replace($fields, ['main_menu_plugin_id' => $instance->id])]);
            }

            $homepage = LayoutPage::query()->where('application', $themes->key($theme))->where('page', 'home')->first();
            if ($digitalProfile && $instance->wasRecentlyCreated) {
                $slideshow = Extension::whereNamespace(JobicSlideshow::class)->firstOrFail();
                $banner = $homepage?->layout?->layoutPlugins()->where('position', 'top')
                    ->whereIn('plugin_id', $slideshow->plugins()->select('id'))->first()?->plugin;
                if ($banner) {
                    $banner->update(['fields' => array_replace([
                        'mobile_banner_id' => null,
                        'carousel_captions' => '1',
                        'carousel_loop' => '1',
                        'carousel_timer' => 'hourglass_timer',
                        'carousel_autoplay' => '5',
                        'carousel_desktop_height' => 'medium',
                        'carousel_mobile_height' => 'medium',
                        'carousel_effect' => 'rotate',
                        'carousel_fade_speed' => 'slow',
                        'carousel_controls_style' => 'split',
                        'carousel_controls_position' => 'bottom_center',
                    ], $banner->fields?->getArrayCopy() ?? [])]);
                }
            }
            $module = Extension::whereNamespace(JobicStarterArticles::class)->firstOrFail();
            $placement = $homepage?->layout?->layoutPlugins()->where('position', 'content')
                ->whereIn('plugin_id', $module->plugins()->select('id'))->oldest('ordering')->first();
            $content = $placement ? $module->plugins()->lockForUpdate()->find($placement->plugin_id) : null;
            $fields = $content?->fields?->getArrayCopy() ?? [];
            if ($content && empty($fields['content_ids'])) {
                $ids = Post::query()->published()
                    ->whereHas('metas', fn ($query) => $query->where('key', DemoPostsSeeder::MARKER)
                        ->whereIn('value', DigitalEditorialSeeder::SLUGS))
                    ->latest('id')->pluck('id')->all();
                if ($ids !== []) {
                    $content->update(['fields' => array_replace([
                        'heading_fa' => 'زندگی و کار دیجیتال',
                        'heading_en' => 'Digital life and work',
                        'intro_fa' => 'راهنماهایی برای طراحی محصول، هوش مصنوعی و عادت‌های کاری بهتر.',
                        'intro_en' => 'Guides to product design, practical AI, and better work habits.',
                        'limit' => '8',
                        ...($digitalProfile ? [
                            'heading_icon' => 'brand-dribbble:#dd8d31',
                            'show_type' => '1',
                            'show_date' => '1',
                        ] : []),
                    ], array_filter($fields, fn ($value) => $value !== null && $value !== ''), [
                        'content_ids' => $ids,
                        'show_samples' => '0',
                    ])]);
                }
            }
        });
    }
}
