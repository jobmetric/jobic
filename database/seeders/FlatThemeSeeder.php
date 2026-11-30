<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Extensions\Module\JobicSlideshow\JobicSlideshow;
use App\Extensions\Module\JobicStarterArticles\JobicStarterArticles;
use App\Extensions\Theme\Parto\Parto;
use App\Support\Layouts\SiteThemes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use JobMetric\Extension\Facades\Extension as ExtensionService;
use JobMetric\Extension\Models\Extension;
use JobMetric\Layout\Models\Layout;
use JobMetric\Layout\Models\LayoutPage;
use RuntimeException;

class FlatThemeSeeder extends Seeder
{
    public function run(SiteThemes $themes): void
    {
        $key = $themes->key($this->installed(Parto::class));
        $modules = [
            'top' => $this->installed(JobicSlideshow::class),
            'content' => $this->installed(JobicStarterArticles::class),
        ];

        DB::transaction(function () use ($key, $modules): void {
            if (LayoutPage::query()->where('application', $key)->where('page', 'home')->exists()) {
                return;
            }

            $layout = Layout::query()->create(['name' => __('site.flat_theme.layout'), 'status' => true]);
            $layout->layoutPages()->create(['application' => $key, 'page' => 'home']);

            foreach ($modules as $position => $module) {
                $name = __('site.flat_theme.layout').' · '.trans($module->info['title']);
                $instance = $module->plugins()->firstOrCreate(
                    $module->info['multiple'] ? ['name' => $name] : [],
                    ['name' => $name, 'fields' => [], 'status' => true],
                );
                $layout->layoutPlugins()->create(['plugin_id' => $instance->id, 'position' => $position, 'ordering' => 0]);
            }
        });
    }

    private function installed(string $namespace): Extension
    {
        $extension = Extension::whereNamespace($namespace)->first();
        if ($extension !== null) {
            return $extension;
        }

        if (! ExtensionService::install($namespace)->ok) {
            throw new RuntimeException('Could not install Flat theme fixture extension: '.$namespace);
        }

        return Extension::whereNamespace($namespace)->firstOrFail();
    }
}
