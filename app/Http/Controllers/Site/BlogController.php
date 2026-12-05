<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\Layouts\SiteThemes;
use App\Support\Layouts\ThemeManifest;
use App\Support\LocalizedDate;
use App\Support\Page;
use App\Support\PublicContentUrl;
use Illuminate\Contracts\View\View;
use JobMetric\Media\Models\Media;
use JobMetric\Post\Models\Post;
use JobMetric\Post\Services\PostLifecycle;

/** Display the public blog index for the active website language. */
final class BlogController extends Controller
{
    /**
     * Render a page of published articles and the theme's blog layout positions.
     *
     * @param SiteThemes $themes
     * @param ThemeManifest $manifest
     * @param PostLifecycle $lifecycle
     *
     * @return View
     */
    public function __invoke(SiteThemes $themes, ThemeManifest $manifest, PostLifecycle $lifecycle): View
    {
        Page::prepare('site-blog', session()->get('site_locale'));
        Page::addStyle('css/site-home.css');
        Page::addStyle('css/site-articles.css');
        Page::addStyle('css/site-blog.css');
        Page::addScript('js/site-carousel.js');
        $locale = app()->getLocale();
        $posts = Post::query()->where('type', 'post')->published()->liveInLocale($locale)
            ->whereNull('password')->whereHas('slugRecord', fn ($slug) => $slug->whereNotNull('slug')->where('slug', '!=', ''))
            ->with('slugRecord')->latest('published_at')->latest('id')->simplePaginate(12);

        $articles = $posts->getCollection()->map(function (Post $post) use ($lifecycle, $locale): array {
            $snapshot = $lifecycle->published($post, $locale);
            $date = $post->published_at?->toIso8601String() ?? $snapshot['published_at'] ?? null;

            return [
                'title' => $snapshot['content']['title'] ?? '',
                'excerpt' => $snapshot['content']['excerpt'] ?? '',
                'url' => PublicContentUrl::for($post),
                'date' => $date,
                'displayDate' => LocalizedDate::format($date, withTime: false),
                'coverId' => collect($snapshot['shared']['media'] ?? [])->firstWhere('collection', 'base')['id'] ?? null,
            ];
        })->filter(fn (array $article): bool => filled($article['title']));

        $covers = Media::query()->whereKey($articles->pluck('coverId')->filter()->unique()->values()->all())
            ->where('type', 'f')->where('collection', 'public')->where('mime_type', 'like', 'image/%')->pluck('uuid', 'id');
        $theme = $themes->active();

        return view('site.blog', [
            'posts' => $posts,
            'articles' => $articles,
            'covers' => $covers,
            'positions' => $theme ? array_keys($manifest->positions($theme->namespace)) : [],
        ] + $themes->pageChrome($theme));
    }
}
