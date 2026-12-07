<?php

declare(strict_types=1);

namespace App\Extensions\Module\JobicTaxonomyList;

use App\Support\Layouts\SiteThemes;
use App\Support\LocalizedDate;
use App\Support\Page;
use App\Support\PublicContentUrl;
use App\Support\TaxonomyPresentation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View as Views;
use JobMetric\Media\Models\Media;
use JobMetric\MultiCalendar\Helpers\NumberTransliterator;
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
        $query = $this->publicPosts($locale)
            ->whereHas('taxonomies', fn ($taxonomies) => $taxonomies->whereKey($term->id));
        $feed = $this->feed(clone $query, $publication, $locale, $type.'-articles');
        $details = $type === 'tag'
            ? ['categories' => $this->tagCategories($query, $locale)]
            : $this->category($term, $query, $locale);

        return Views::file(__DIR__.'/resources/views/'.($type === 'tag' ? 'tag' : 'archive').'.blade.php', [
            'title' => TaxonomyPresentation::name($term),
            'termId' => (int) $term->id,
            'total' => $this->articleCount($feed['posts']->total(), $locale),
            'stylesheet' => file_get_contents(__DIR__.'/assets/archive.css'),
        ] + $feed + $details + $themes->pageChrome());
    }

    /**
     * Query articles that are publicly readable in the website language.
     *
     * @param string $locale
     *
     * @return Builder<Post>
     */
    private function publicPosts(string $locale): Builder
    {
        return Post::query()->where('type', 'post')->published()->liveInLocale($locale)
            ->whereNull('password')->whereHas('slugRecord', fn ($record) => $record->where('slug', '!=', ''));
    }

    /**
     * Build the paginated article cards for a public term.
     *
     * @param Builder<Post> $query
     * @param PostLifecycle $publication
     * @param string $locale
     * @param string $fragment
     *
     * @return array<string, mixed>
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    private function feed(Builder $query, PostLifecycle $publication, string $locale, string $fragment): array
    {
        $posts = $query->with(['slugRecord', 'taxonomies' => fn ($terms) => $terms->where('type', 'category')
            ->where('status', true)->with(['slugRecord', 'translations'])->orderBy($terms->qualifyColumn('id'))])
            ->latest('published_at')->latest('id')->paginate(6)->fragment($fragment);
        abort_if($posts->currentPage() > $posts->lastPage(), 404);
        $articles = $posts->getCollection()->map(function (Post $post) use ($publication, $locale): array {
            $snapshot = $publication->published($post, $locale);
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

        return compact('posts', 'articles', 'covers');
    }

    /**
     * Find the category's public cover, immediate subcategories and tags.
     *
     * @param Taxonomy $term
     * @param Builder<Post> $posts
     * @param string $locale
     *
     * @return array<string, mixed>
     */
    private function category(Taxonomy $term, Builder $posts, string $locale): array
    {
        $images = $term->files()->wherePivotIn('collection', ['base', 'seo_image'])->where('type', 'f')
            ->where((new Media)->qualifyColumn('collection'), 'public')->where('mime_type', 'like', 'image/%')->get();
        $cover = $images->firstWhere('pivot.collection', 'base') ?? $images->firstWhere('pivot.collection', 'seo_image');
        $children = $this->publicTerms('category')->where('parent_id', $term->id)->get();
        $childCounts = $children->isEmpty() ? collect() : $this->termCounts($this->publicPosts($locale), 'categories', $children->modelKeys());
        $tagCounts = $this->termCounts($posts, 'tags');
        $tags = $this->publicTerms('tag')->whereKey($tagCounts->keys()->all())->get()
            ->sortByDesc(fn (Taxonomy $tag) => $tagCounts[$tag->id])->take(12);

        return [
            'summary' => trim((string) ($term->getTranslation('meta_description', $locale) ?? '')),
            'coverUrl' => $cover ? route('media.image.responsive', ['uuid' => $cover->uuid]
                + (in_array($cover->mime_type, ['image/jpeg', 'image/png', 'image/webp', 'image/bmp'], true)
                    ? ['w' => 960, 'h' => 600] : [])) : null,
            'children' => $children->map(fn (Taxonomy $child): array => $this->termLink($child) + [
                'count' => $this->articleCount((int) ($childCounts[$child->id] ?? 0), $locale),
            ])->all(),
            'tags' => $tags->map($this->termLink(...))->values()->all(),
        ];
    }

    /**
     * Count the tag's public articles by category across all result pages.
     *
     * @param Builder<Post> $posts
     * @param string $locale
     *
     * @return list<array{name: string, url: string, count: string}>
     */
    private function tagCategories(Builder $posts, string $locale): array
    {
        $counts = $this->termCounts($posts, 'categories');

        return $this->publicTerms('category')->whereKey($counts->keys()->all())->get()
            ->map(fn (Taxonomy $term): array => $this->termLink($term) + [
                'count' => $this->articleCount((int) $counts[$term->id], $locale),
            ])->all();
    }

    /**
     * Count matching live articles once per term.
     *
     * @param Builder<Post> $posts
     * @param string $collection
     * @param list<int>|null $ids
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function termCounts(Builder $posts, string $collection, ?array $ids = null): \Illuminate\Support\Collection
    {
        $post = $posts->getModel();

        return DB::table(config('taxonomy.tables.taxonomy_relation'))
            ->where('taxonomizable_type', $post->getMorphClass())
            ->where('collection', $collection)
            ->when($ids !== null, fn ($query) => $query->whereIn('taxonomy_id', $ids))
            ->whereIn('taxonomizable_id', $posts->select($post->qualifyColumn('id')))
            ->groupBy('taxonomy_id')->selectRaw('taxonomy_id, COUNT(DISTINCT taxonomizable_id) AS total')
            ->pluck('total', 'taxonomy_id');
    }

    /**
     * Query active terms with a valid public archive URL.
     *
     * @param string $type
     *
     * @return Builder<Taxonomy>
     */
    private function publicTerms(string $type): Builder
    {
        return Taxonomy::query()->where('type', $type)->where('status', true)
            ->whereHas('slugRecord', fn ($slug) => $slug->where('slug', '!=', ''))
            ->with(['slugRecord', 'translations'])->orderBy('ordering')->orderBy('id');
    }

    /**
     * Build the translated label and public route for a loaded term.
     *
     * @param Taxonomy $term
     *
     * @return array{name: string, url: string}
     */
    private function termLink(Taxonomy $term): array
    {
        return [
            'name' => TaxonomyPresentation::name($term),
            'url' => route('jobic.taxonomy-list.archive', ['type' => $term->type, 'slug' => $term->slug]),
        ];
    }

    /**
     * Format a term's article count in the website language.
     *
     * @param int $count
     * @param string $locale
     *
     * @return string
     */
    private function articleCount(int $count, string $locale): string
    {
        return trans_choice('jobic-terms::module.article_count', $count, [
            'number' => NumberTransliterator::trNum((string) $count, $locale),
        ]);
    }
}
