<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\Layouts\SiteThemes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use JobMetric\Layout\Models\Layout;
use JobMetric\Layout\Models\LayoutPage;

/** Create the active theme's independently configurable blog layout. */
final class BlogLayoutSeeder extends Seeder
{
    public function run(SiteThemes $themes): void
    {
        $theme = $themes->activeKey();
        if ($theme === null) {
            return;
        }

        DB::transaction(function () use ($theme): void {
            if (LayoutPage::query()->where('application', $theme)->where('page', 'blog')->exists()) {
                return;
            }

            $layout = Layout::query()->create(['name' => __('site.blog.title'), 'status' => true]);
            $layout->layoutPages()->create(['application' => $theme, 'page' => 'blog']);
        });
    }
}
