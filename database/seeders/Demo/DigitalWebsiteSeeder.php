<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Support\PublicContentUrl;
use Database\Seeders\RozanehSlideshowSeeder;
use Database\Seeders\SamplePagesSeeder;
use Database\Seeders\WebsiteInstallationSeeder;
use Illuminate\Database\Seeder;
use JobMetric\Media\Models\Media;
use JobMetric\Setting\Facades\Setting as Settings;
use JobMetric\Setting\Models\Setting;
use RuntimeException;

/** Install the digital website selected by the installation owner. */
final class DigitalWebsiteSeeder extends Seeder
{
    public function run(User $actor): void
    {
        $this->verifyBundledImages();
        $this->call(WebsiteInstallationSeeder::class);
        $this->callWith(SamplePagesSeeder::class, ['actor' => $actor]);
        $this->callWith(DigitalEditorialSeeder::class, ['actor' => $actor]);
        $this->callWith(DemoMenusSeeder::class, ['digitalProfile' => true]);
        $this->callWith(DemoWebsiteSeeder::class, ['digitalProfile' => true]);
        $this->call(BlogEditorialSeeder::class);
        $this->callWith(DemoCommentsSeeder::class, ['actor' => $actor]);

        $cover = Media::query()->where('type', 'f')->where('name', 'rozaneh-courtyard')->where('extension', 'webp')
            ->whereIn('parent_id', Media::query()->select('id')->where('type', 'c')->whereNull('parent_id')->where('name', 'Jobic'))
            ->sole();
        foreach ([
            'meta_title' => null, 'meta_description' => null, 'meta_keywords' => null,
            'open_graph_image' => (string) $cover->id, 'robots_index' => '1', 'robots_follow' => '1',
        ] as $key => $value) {
            Setting::query()->firstOrCreate(['form' => 'jobic_seo', 'key' => $key], [
                'value' => $value, 'is_json' => false,
            ]);
        }
        Setting::query()->firstOrCreate(['form' => 'jobic_social_networks', 'key' => 'networks'], [
            'value' => json_encode([
                ['type' => 'github', 'slug' => 'MajidMohammadian'],
                ['type' => 'linkedin', 'slug' => 'majidmohammadian'],
            ], JSON_THROW_ON_ERROR),
            'is_json' => true,
        ]);
        Settings::invalidateCache();
    }

    /** Reject incomplete or invalid media bundles before importing any sample records. */
    private function verifyBundledImages(): void
    {
        $covers = array_map(SamplePagesSeeder::coverPath(...), [...PublicContentUrl::PAGE_SLUGS, ...DigitalEditorialSeeder::SLUGS]);
        $slides = array_map(
            fn (string $name): string => public_path('images/themes/rozaneh/'.$name.'.webp'),
            array_keys(RozanehSlideshowSeeder::IMAGES),
        );
        foreach ([...$covers, ...$slides] as $path) {
            if (! is_readable($path) || (@getimagesize($path)[2] ?? null) !== IMAGETYPE_WEBP) {
                throw new RuntimeException('Missing or invalid digital website image: '.basename($path));
            }
        }
    }
}
