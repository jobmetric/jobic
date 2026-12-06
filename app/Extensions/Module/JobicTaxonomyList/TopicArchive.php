<?php

declare(strict_types=1);

namespace App\Extensions\Module\JobicTaxonomyList;

use App\Support\Layouts\SiteThemes;
use App\Support\Page;
use App\Support\PublicContentUrl;
use App\Support\TaxonomyPresentation;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as Views;
use JobMetric\Post\Models\Post;
use JobMetric\Post\Services\PostLifecycle;
use JobMetric\Taxonomy\Models\Taxonomy;

/** Render the public archive owned by the Categories and Tags module. */
final class TopicArchive
{
    /**
     * List published posts assigned to the selected public term.
     *
     * @param string $type
     * @param string $slug
     * @param PostLifecycle $publication
     * @param SiteThemes $themes
     *
     * @return View
     */
    public function __invoke(string $type, string $slug, PostLifecycle $publication, SiteThemes $themes): View
    {
        Page::prepare('taxonomy-list-archive', session()->get('site_locale'));
        Page::addStyle('css/site-home.css');
        Page::addStyle('css/site-blog.css');
        $locale = app()->getLocale();
        $term = Taxonomy::query()->where('type', $type)->where('status', true)
            ->whereHas('slugRecord', fn ($record) => $record->where('slug', $slug))->firstOrFail();
        $posts = Post::query()->where('type', 'post')->published()->liveInLocale($locale)
            ->whereNull('password')->whereHas('slugRecord')
            ->whereHas('taxonomies', fn ($query) => $query->whereKey($term->id))
            ->with('slugRecord')->latest('published_at')->latest('id')->simplePaginate(12)
            ->through(function (Post $post) use ($publication, $locale): array {
                $content = $publication->published($post, $locale)['content'] ?? [];

                return [
                    'title' => $content['title'] ?? '',
                    'excerpt' => $content['excerpt'] ?? '',
                    'url' => PublicContentUrl::for($post),
                ];
            });

        return Views::file(__DIR__.'/resources/views/archive.blade.php', [
            'title' => TaxonomyPresentation::name($term),
            'posts' => $posts,
        ] + $themes->pageChrome());
    }
}
