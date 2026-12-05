<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Extensions\Module\JobicSlideshow\JobicSlideshow;
use App\Extensions\Theme\Rozaneh\Rozaneh;
use App\Services\Posts\Posts;
use App\Support\Layouts\SiteThemes;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use JobMetric\Extension\Models\Extension;
use JobMetric\Extension\Models\Plugin;
use JobMetric\Layout\Models\LayoutPage;
use JobMetric\Media\FileManager;
use JobMetric\Media\Models\Media;
use JobMetric\Post\Models\Post;

/** Register the editable media and banner used by the Rozaneh homepage. */
final class RozanehSlideshowSeeder extends Seeder
{
    public const IMAGES = ['hero' => 'rozaneh-arch', 'courtyard' => 'rozaneh-courtyard'];

    public function run(FileManager $files, Posts $posts, SiteThemes $themes): void
    {
        $folder = Media::query()->where('type', 'c')->whereNull('parent_id')
            ->where('name', 'Jobic')->first() ?? $files->createFolder('Jobic', null);

        $ids = [];
        foreach (self::IMAGES as $source => $name) {
            $path = public_path('images/themes/rozaneh/'.$source.'.webp');
            $image = $files->upload(new UploadedFile($path, $name.'.webp', 'image/webp', null, true),
                (int) $folder->id, resolution: 'skip', allowDuplicate: true);
            $ids[] = (int) $image->id;
        }

        DB::transaction(function () use ($posts, $themes, $ids): void {
            $banner = Post::query()->where('type', 'banner')->hasMetaKey('jobic_rozaneh_home_banner')->first();
            if ($banner === null) {
                $translations = [];
                foreach (['en', 'fa'] as $locale) {
                    $translations[$locale] = ['title' => trans('site.rozaneh_banner', [], $locale)];
                }
                $banner = $posts->save('banner', [
                    'status' => 'publish',
                    'translation' => $translations,
                    'media' => ['gallery' => $ids],
                ], null, null)->data['post'];
                $banner->storeMetadata('jobic_rozaneh_home_banner', true);
            }

            $theme = Extension::whereNamespace(Rozaneh::class)->first();
            $slideshow = Extension::whereNamespace(JobicSlideshow::class)->first();
            if ($theme === null || $slideshow === null) {
                return;
            }

            $assignment = LayoutPage::query()->where('application', $themes->key($theme))->where('page', 'home')->first();
            $placement = $assignment?->layout?->layoutPlugins()->where('position', 'top')
                ->whereIn('plugin_id', $slideshow->plugins()->select('id'))->orderBy('ordering')->first();
            $instance = $placement ? Plugin::query()->lockForUpdate()->find($placement->plugin_id) : null;
            $fields = $instance?->fields?->getArrayCopy() ?? [];
            if ($instance && ! array_key_exists('banner_id', $fields)) {
                $instance->forceFill(['fields' => $fields + ['banner_id' => (string) $banner->id]])->save();
            }
        });
    }
}
