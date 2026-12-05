<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Extensions\Module\JobicMenu\JobicMenu;
use App\Extensions\Module\JobicSlideshow\JobicSlideshow;
use App\Extensions\Module\JobicStarterArticles\JobicStarterArticles;
use App\Extensions\Theme\Rozaneh\Rozaneh;
use App\Support\Layouts\SiteThemes;
use App\Support\Extensions\Runtime;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use JobMetric\Extension\Facades\Extension as ExtensionService;
use JobMetric\Extension\Models\Extension;
use JobMetric\Layout\Models\Layout;
use JobMetric\Layout\Models\LayoutPage;
use RuntimeException;

class WebsiteInstallationSeeder extends Seeder
{
    public function run(SiteThemes $themes, bool $starterContent = true): void
    {
        $this->call(InstallationSeeder::class);

        $theme = $this->install(Rozaneh::class);
        $this->install(JobicMenu::class);
        $modules = [
            'top' => $this->install(JobicSlideshow::class),
            'content' => $this->install(JobicStarterArticles::class),
        ];
        $key = $themes->key($theme);

        if ($themes->activeKey() === null) {
            $runtime = app(Runtime::class);
            $runtime->locked(fn () => $runtime->set($theme->namespace, true));
        }

        DB::transaction(function () use ($key, $modules, $starterContent): void {
            $assignment = LayoutPage::query()->where('application', $key)->where('page', 'home')->first();
            if ($assignment) {
                $layout = $assignment->layout;
            } else {
                $layout = Layout::query()->create(['name' => __('site.starter_layout'), 'status' => true]);
                $layout->layoutPages()->create(['application' => $key, 'page' => 'home']);
            }
            if (! $starterContent || $layout->layoutPlugins()->exists()) {
                return;
            }

            foreach ($modules as $position => $module) {
                $instance = $module->plugins()->firstOrCreate([], [
                    'name' => trans($module->info['title']),
                    'fields' => [],
                    'status' => true,
                ]);
                $layout->layoutPlugins()->create([
                    'plugin_id' => $instance->id,
                    'position' => $position,
                    'ordering' => 0,
                ]);
            }
        });
        $this->call(BlogLayoutSeeder::class);
        if ($starterContent) {
            $this->call(RozanehSlideshowSeeder::class);
        }
    }

    private function install(string $namespace): Extension
    {
        $extension = Extension::whereNamespace($namespace)->first();
        if ($extension !== null) {
            return $extension;
        }

        if (! ExtensionService::install($namespace)->ok) {
            throw new RuntimeException('Could not install bundled website extension: '.$namespace);
        }

        return Extension::whereNamespace($namespace)->firstOrFail();
    }
}
