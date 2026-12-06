<?php
declare(strict_types=1);

namespace App\Extensions\Module\JobicSlideshow;

use App\Contracts\DeviceModulePreview;
use App\Support\GalleryItemForms;
use App\Support\LocaleCatalog;
use App\Support\Extensions\JsonModule;
use JobMetric\Extension\Kernel\ExtensionCore;
use JobMetric\Media\Http\Resources\MediaResource;
use JobMetric\Media\Models\Media;
use JobMetric\Post\Models\Post;
use JobMetric\Post\Services\PostLifecycle;

/** Register a bundled slideshow extension. */
final class JobicSlideshow extends JsonModule implements DeviceModulePreview
{
    /**
     * Configure the bundled extension.
     *
     * @param ExtensionCore $extension
     *
     * @return void
     */
    public function configuration(ExtensionCore $extension): void {}

    /**
     * Render the starter slideshow content.
     *
     * @param array<string, mixed> $options
     *
     * @return string|null
     * @throws \JsonException
     * @throws \InvalidArgumentException
     */
    public function handle(array $options = []): ?string
    {
        return $this->renderSlideshow($options, null);
    }

    /**
     * Render the unsaved slideshow settings for the selected preview device.
     *
     * @param array<string, mixed> $options
     * @param string $device
     *
     * @return string|null
     * @throws \JsonException
     * @throws \InvalidArgumentException
     */
    public function preview(array $options, string $device): ?string
    {
        return $this->renderSlideshow($options, $device);
    }

    /**
     * Resolve settings and choose published galleries for the requested viewport.
     *
     * @param array<string, mixed> $options
     * @param string|null $device Override responsive selection for the admin preview.
     *
     * @return string|null
     * @throws \JsonException
     * @throws \InvalidArgumentException
     */
    private function renderSlideshow(array $options, ?string $device): ?string
    {
        $options = $this->settings($options);
        $settings = [
            'loop' => (string) ($options['carousel_loop']) === '1',
            'arrows' => (string) ($options['carousel_arrows']) === '1',
            'dots' => (string) ($options['carousel_dots']) === '1',
            'captions' => (string) ($options['carousel_captions']) === '1',
            'interval' => (int) ($options['carousel_autoplay']),
            'timer' => $options['carousel_timer'],
            'effect' => $options['carousel_effect'],
            'direction' => $options['carousel_direction'],
            'fade_speed' => $options['carousel_fade_speed'],
            'controls_style' => $options['carousel_controls_style'],
            'controls_color' => $options['carousel_controls_color'],
            'controls_position' => $options['carousel_controls_position'],
            'pause_hover' => (string) ($options['carousel_pause_hover']) === '1',
            'pause_offscreen' => (string) $options['carousel_pause_offscreen'] === '1',
            'swipe' => (string) $options['carousel_swipe'] === '1',
            'start' => $options['carousel_start'],
            'desktop_height' => $options['carousel_desktop_height'],
            'mobile_height' => $options['carousel_mobile_height'],
            'ratio' => $options['carousel_ratio'],
            'fit' => $options['carousel_fit'],
            'caption_position' => $options['carousel_caption_position'],
            'caption_color' => $options['carousel_caption_color'],
            'caption_shade' => $options['carousel_caption_shade'],
        ];
        $desktopId = (int) ($options['banner_id'] ?? 0);
        $mobileId = (int) ($options['mobile_banner_id'] ?? 0);
        if ($desktopId === 0 && $mobileId === 0) {
            return view('site.starter.slideshow', ['settings' => $settings, 'previewDevice' => $device])->render();
        }

        $desktop = $desktopId ? $this->slides($desktopId) : [];
        $mobile = $mobileId && $mobileId !== $desktopId ? $this->slides($mobileId) : $desktop;
        if ($device !== null || $desktop === [] || $mobile === [] || $desktopId === $mobileId || $mobileId === 0) {
            $slides = $device === 'mobile' ? ($mobile ?: $desktop) : ($desktop ?: $mobile);

            return $slides === [] ? null : view('site.starter.banner-slideshow', [
                'slides' => $slides, 'settings' => $settings, 'previewDevice' => $device,
            ])->render();
        }

        return view('site.starter.responsive-slideshow', compact('desktop', 'mobile', 'settings'))->render();
    }

    /**
     * Resolve the public slide content and image variants from a published banner.
     *
     * @param int $bannerId
     *
     * @return list<array<string, mixed>>
     */
    private function slides(int $bannerId): array
    {
        $banner = Post::query()->where('type', 'banner')->published()->find($bannerId);
        if (! $banner) {
            return [];
        }
        $lifecycle = app(PostLifecycle::class);
        $snapshot = $lifecycle->published($banner, app()->getLocale());
        foreach (array_keys(LocaleCatalog::all()) as $locale) {
            if ($snapshot !== null) {
                break;
            }
            $snapshot = $lifecycle->published($banner, $locale);
        }
        $shared = $snapshot['shared'] ?? [];
        $gallery = collect($shared['media'] ?? [])->where('collection', 'gallery')->pluck('id')->all();
        $metadata = $shared['metadata'][GalleryItemForms::METADATA_KEY]['gallery'] ?? [];
        $ids = array_values(array_unique([...array_intersect(array_keys($metadata), $gallery), ...$gallery]));
        $mobileIds = array_filter(array_map(fn ($item) => (int) ($item['mobile_image_id'] ?? 0), $metadata));
        $images = Media::query()->whereIn('id', [...$ids, ...$mobileIds])
            ->where('type', 'f')->where('collection', 'public')->where('mime_type', 'like', 'image/%')->get()->keyBy('id');
        $slides = [];
        foreach ($ids as $id) {
            if (! $images->has($id)) {
                continue;
            }
            $image = MediaResource::make($images->get($id))->resolve(request());
            if (($image['mime_group'] ?? null) === 'image') {
                $item = $metadata[$id] ?? [];
                $mobile = $images->get((int) ($item['mobile_image_id'] ?? 0));
                $url = $item['url'] ?? '';
                $slides[] = [
                    'src' => route('media.image.responsive', ['uuid' => $image['uuid'], 'w' => 1440, 'h' => 960]),
                    'small_src' => route('media.image.responsive', ['uuid' => $image['uuid'], 'w' => 720, 'h' => 480]),
                    'thumb_src' => route('media.image.responsive', ['uuid' => $image['uuid'], 'w' => 160, 'h' => 96]),
                    'mobile_src' => $mobile ? route('media.image.responsive', ['uuid' => $mobile->uuid, 'w' => 720, 'h' => 960]) : null,
                    'title' => $item['title'] ?? '',
                    'description' => $item['description'] ?? '',
                    'alt' => $item['alt'] ?? $item['title'] ?? '',
                    'url' => is_string($url) && filter_var($url, FILTER_VALIDATE_URL)
                        && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) ? $url : null,
                    'button_label' => $item['button_label'] ?? '',
                    'focus' => $item['focus'] ?? 'center',
                    'duration' => max(0, min(120, (int) ($item['duration'] ?? 0))),
                ];
            }
        }

        return $slides;
    }
}
