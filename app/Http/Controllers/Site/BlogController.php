<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\Layouts\SiteThemes;
use App\Support\Layouts\ThemeManifest;
use App\Support\LocalizedDate;
use App\Support\Page;
use App\Support\PublicContentUrl;
use App\Support\TaxonomyPresentation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use JobMetric\Media\Models\Media;
use JobMetric\Post\Models\Post;
use JobMetric\Post\Services\PostLifecycle;
use JobMetric\Taxonomy\Models\Taxonomy;

/** Display the public blog index for the active website language. */
final class BlogController extends Controller
{
    /**
     * Render a page of published articles and the theme's blog layout positions.
     *
     * @param Request $request
     * @param SiteThemes $themes
     * @param ThemeManifest $manifest
     * @param PostLifecycle $lifecycle
     *
     * @return View
     */
    public function __invoke(Request $request, SiteThemes $themes, ThemeManifest $manifest, PostLifecycle $lifecycle): View
    {
        Page::prepare('site-blog', session()->get('site_locale'));
        Page::addStyle('css/site-home.css');
        Page::addStyle('css/site-articles.css');
        Page::addStyle('css/site-blog.css');
        Page::addScript('js/site-carousel.js');
        $locale = app()->getLocale();
        $categories = Taxonomy::query()->where('type', 'category')->where('status', true)
            ->whereHas('slugRecord', fn ($slug) => $slug->where('slug', '!=', ''))
            ->with(['slugRecord', 'translations'])->orderBy('ordering')->orderBy('id')->get()->keyBy('slug');
        $filter = $request->query()['category'] ?? null;
        abort_if($filter !== null && (! is_string($filter) || ! $categories->has($filter)), 404);
        $category = $filter !== null ? $categories->get($filter) : null;
        $query = Post::query()->where('type', 'post')->published()->liveInLocale($locale)
            ->whereNull('password')->whereHas('slugRecord', fn ($slug) => $slug->where('slug', '!=', ''));
        $posts = (clone $query)->when($category !== null, fn ($posts) => $posts
            ->whereHas('taxonomies', fn ($terms) => $terms->whereKey($category->id)))
            ->with(['slugRecord', 'taxonomies' => fn ($terms) => $terms->where('type', 'category')
                ->where('status', true)->with(['slugRecord', 'translations'])->orderBy($terms->qualifyColumn('id'))])
            ->latest('published_at')->latest('id')->paginate(6)
            ->appends($filter === null ? [] : ['category' => $filter])->fragment('latest-articles');

        $articles = $posts->getCollection()->map(function (Post $post) use ($lifecycle, $locale): array {
            $snapshot = $lifecycle->published($post, $locale);
            $date = $post->published_at?->toIso8601String() ?? $snapshot['published_at'] ?? null;

            return [
                'title' => $snapshot['content']['title'] ?? '',
                'excerpt' => $snapshot['content']['excerpt'] ?? '',
                'url' => PublicContentUrl::for($post),
                'date' => $date,
                'displayDate' => LocalizedDate::format($date, withTime: false),
                'category' => $post->taxonomies->first(),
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
            'categories' => $categories->map(fn (Taxonomy $term) => TaxonomyPresentation::name($term)),
            'filter' => $filter,
            'articleCount' => $category === null ? $posts->total() : $query->count(),
            'positions' => $theme ? array_keys($manifest->positions($theme->namespace)) : [],
        ] + $themes->pageChrome($theme));
    }
}
