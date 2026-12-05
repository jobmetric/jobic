<?php
declare(strict_types=1);

namespace App\Extensions\Module\JobicStarterArticles;

use App\Support\Extensions\JsonModule;
use App\CustomFields\IconPicker\IconPicker;
use App\Support\LocalizedDate;
use JobMetric\Extension\Kernel\ExtensionCore;
use JobMetric\Media\Models\Media;
use JobMetric\Post\Facades\PostTypeRegistry;
use JobMetric\Post\Models\Post;
use JobMetric\Post\Services\PostLifecycle;

/** Register a bundled articles extension. */
final class JobicStarterArticles extends JsonModule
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
     * Render selected public content in the website language or the starter samples.
     *
     * @param array<string, mixed> $options
     *
     * @return string|null
     * @throws \Throwable
     */
    public function handle(array $options = []): ?string
    {
        $settings = $this->settings($options);
        $locale = app()->getLocale();
        $ids = array_values(array_unique(array_map('intval', (array) ($settings['content_ids'] ?? []))));
        $heading = trim((string) ($settings['heading_'.$locale] ?? ''));
        $icon = IconPicker::selection($settings['heading_icon']);
        $sample = $settings['source'] === 'manual' && $ids === [];
        $showHeading = (string) $settings['show_heading'] === '1';
        $articles = $sample
            ? ((string) $settings['show_samples'] === '1'
                ? array_map(static fn (array $item): array => ['title' => $item[0], 'excerpt' => $item[1]], __('site.articles'))
                : [])
            : $this->publishedArticles($settings, $ids, $locale);

        return $articles === [] ? null : view('site.starter.articles', [
            'articles' => $articles,
            'heading' => $heading !== '' ? $heading : __($sample ? 'site.content_module.sample_heading' : 'site.content_module.heading_default'),
            'intro' => trim((string) ($settings['intro_'.$locale] ?? '')),
            'layout' => $settings['layout'],
            'showHeading' => $showHeading,
            'headingIcon' => $icon['name'] ?? null,
            'headingIconColor' => $icon['color'] ?? null,
            'showExcerpt' => (string) $settings['show_excerpt'] === '1',
            'showDate' => (string) $settings['show_date'] === '1',
            'showType' => (string) $settings['show_type'] === '1',
        ])->render();
    }

    /**
     * Build cards from live revisions and resolve only public cover images.
     *
     * @param array<string, mixed> $settings
     * @param list<int> $ids
     * @param string $locale
     *
     * @return list<array<string, mixed>>
     */
    private function publishedArticles(array $settings, array $ids, string $locale): array
    {
        $query = Post::query()->published()->liveInLocale($locale)->whereNull('password');
        $type = match ($settings['source']) {
            'latest_posts' => ['post'],
            'latest_pages' => ['page'],
            default => ['post', 'page'],
        };
        $query->whereIn('type', $type);
        $manual = $settings['source'] === 'manual';
        $posts = $manual
            ? $query->whereKey($ids)->get()->keyBy('id')
            : $query->orderByDesc('published_at')->orderByDesc('id')->limit(96)->get()->keyBy('id');

        $articles = [];
        $publication = app(PostLifecycle::class);
        foreach ($manual ? $ids : $posts->keys()->all() as $id) {
            $post = $posts->get($id);
            $live = $post ? $publication->published($post, $locale) : null;
            if (blank($live['content']['title'] ?? null)) {
                continue;
            }
            $slug = $live['shared']['slug'] ?? null;
            $path = trim(PostTypeRegistry::for($post->type)->getUrlPrefix().'/'.$slug, '/');
            $articles[] = [
                'title' => $live['content']['title'],
                'excerpt' => $live['content']['excerpt'] ?? '',
                'type' => $post->type,
                'date' => $live['published_at'] ?? $post->published_at?->toIso8601String(),
                'url' => (string) $settings['link_titles'] === '1' && filled($slug) && $post->getFullUrl() === $path
                    ? route('site.content', ['type' => $post->type, 'post' => $post->id, 'path' => $path]) : null,
                'cover' => (string) $settings['show_image'] === '1'
                    ? collect($live['shared']['media'] ?? [])->firstWhere('collection', 'base')['id'] ?? null : null,
            ];
        }

        $articles = match ($settings['order']) {
            'newest' => collect($articles)->sortByDesc('date')->values()->all(),
            'oldest' => collect($articles)->sortBy('date')->values()->all(),
            'title_order' => collect($articles)->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)->values()->all(),
            default => $articles,
        };
        $articles = array_slice($articles, 0, (int) $settings['limit']);
        $covers = array_filter(array_column($articles, 'cover'));
        $images = $covers === [] ? collect() : Media::query()->whereKey($covers)
            ->where('type', 'f')->where('collection', 'public')->where('mime_type', 'like', 'image/%')->get()->keyBy('id');

        return array_map(static function (array $article) use ($images, $settings): array {
            $image = $images->get($article['cover']);
            $article['image'] = $image ? route('media.image.responsive', ['uuid' => $image->uuid, 'w' => 720, 'h' => 480]) : null;
            $article['displayDate'] = (string) $settings['show_date'] === '1' && $article['date'] ? LocalizedDate::format($article['date'], false) : null;

            return $article;
        }, $articles);
    }
}
