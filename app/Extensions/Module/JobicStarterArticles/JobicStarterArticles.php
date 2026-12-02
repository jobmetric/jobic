<?php
declare(strict_types=1);

namespace App\Extensions\Module\JobicStarterArticles;

use App\Support\Extensions\JsonModule;
use JobMetric\Extension\Kernel\ExtensionCore;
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
        $ids = (array) ($settings['content_ids'] ?? []);
        $heading = trim((string) ($settings['heading_'.$locale] ?? ''));
        $articles = __('site.articles');

        if ($ids !== []) {
            $posts = Post::query()->published()->whereIn('type', ['post', 'page'])
                ->whereNull('password')->whereKey($ids)->get()->keyBy('id');
            $publication = app(PostLifecycle::class);
            $articles = [];
            foreach (array_unique($ids) as $id) {
                $post = $posts->get($id);
                $content = $post ? ($publication->published($post, $locale)['content'] ?? []) : [];
                if (filled($content['title'] ?? null)) {
                    $articles[] = [$content['title'], $content['excerpt'] ?? ''];
                }
            }
        } elseif ((string) $settings['show_samples'] === '0') {
            return null;
        }

        return $articles === [] ? null : view('site.starter.articles', [
            'articles' => $articles,
            'heading' => $heading !== '' ? $heading : __($ids === [] ? 'site.content_module.sample_heading' : 'site.content_module.heading_default'),
            'list' => $settings['layout'] === 'list',
            'showExcerpt' => (string) $settings['show_excerpt'] === '1',
        ])->render();
    }
}
