<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Extensions\Module\JobicMenu\JobicMenu;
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
    public function run(SiteThemes $themes): void
    {
        $theme = Extension::whereNamespace(Rozaneh::class)->first();
        if ($theme === null) {
            return;
        }

        $this->call(FlatThemeSeeder::class);

        DB::transaction(function () use ($theme, $themes): void {
            $menu = DemoTaxonomiesSeeder::find('menu', 'main-menu');
            $header = $theme->plugins()->lockForUpdate()->first();
            if ($menu === null || $header === null) {
                return;
            }

            $module = Extension::whereNamespace(JobicMenu::class)->firstOrFail();
            $instance = $module->plugins()->firstOrCreate(['name' => 'Jobic demo header menu'], [
                'status' => true,
                'fields' => ['menu_id' => $menu->id, 'menu_view' => 'mega'],
            ]);
            if (! $instance->wasRecentlyCreated) {
                return;
            }

            $fields = $header->fields?->getArrayCopy() ?? [];
            if (empty($fields['main_menu_plugin_id'])) {
                $header->update(['fields' => array_replace($fields, ['main_menu_plugin_id' => $instance->id])]);
            }

            $homepage = LayoutPage::query()->where('application', $themes->key($theme))->where('page', 'home')->first();
            $module = Extension::whereNamespace(JobicStarterArticles::class)->firstOrFail();
            $placement = $homepage?->layout?->layoutPlugins()->where('position', 'content')
                ->whereIn('plugin_id', $module->plugins()->select('id'))->oldest('ordering')->first();
            $content = $placement ? $module->plugins()->lockForUpdate()->find($placement->plugin_id) : null;
            $fields = $content?->fields?->getArrayCopy() ?? [];
            if ($content && empty($fields['content_ids'])) {
                $ids = Post::query()->published()
                    ->whereHas('metas', fn ($query) => $query->where('key', DemoPostsSeeder::MARKER)
                        ->whereIn('value', ['welcome-post', 'about-page']))
                    ->oldest('id')->pluck('id')->all();
                if ($ids !== []) {
                    $content->update(['fields' => array_replace($fields, ['content_ids' => $ids])]);
                }
            }
        });
    }
}
