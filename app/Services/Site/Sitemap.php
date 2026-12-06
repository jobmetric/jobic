<?php

declare(strict_types=1);

namespace App\Services\Site;

use App\Facades\Hooks;
use App\Extensions\Module\JobicTaxonomyList\JobicTaxonomyList;
use App\Support\Extensions\Runtime;
use App\Support\LocaleCatalog;
use App\Support\PublicContentUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use JobMetric\Post\Facades\PostTypeRegistry;
use JobMetric\Post\Models\Post;
use JobMetric\Taxonomy\Models\Taxonomy;
use Throwable;

/** Build the public sitemap catalog and validate extension contributions. */
final class Sitemap
{
    public const PAGE_SIZE = 500;
    public const XML_NAMESPACE = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    private ?string $locale = null;

    /**
     * Resolve the language served to a first-time visitor.
     *
     * @return string
     */
    public function locale(): string
    {
        return $this->locale ??= LocaleCatalog::resolve(config('app.locale'));
    }

    /**
     * Resolve an English translation key or use its literal source label.
     *
     * @param string $label
     *
     * @return string
     */
    public function label(string $label): string
    {
        $translated = trans($label, [], 'en');

        return is_string($translated) ? $translated : $label;
    }

    /**
     * Build an absolute URL using the configured website address.
     *
     * @param string $path
     *
     * @return string
     */
    public function absolute(string $path): string
    {
        return rtrim(config('app.url'), '/').'/'.ltrim($path, '/');
    }

    /**
     * Build the canonical address of a sitemap file.
     *
     * @param string $key
     * @param int $page
     *
     * @return string
     */
    public function file(string $key, int $page): string
    {
        return $this->absolute($key === 'static' && $page === 1 ? 'sitemap-static.xml' : "sitemap-{$key}-{$page}.xml");
    }

    /**
     * Produce fixed links in display order, followed by extension pages.
     *
     * @return list<array{loc: string, label: string}>
     */
    public function fixed(): array
    {
        $defaults = [
            'home' => ['route' => 'home', 'label' => 'sitemap.home'],
            'blog' => ['route' => 'site.blog', 'label' => 'sitemap.blog'],
            'privacy' => ['route' => 'legal.privacy', 'label' => 'sitemap.privacy'],
            'cookies' => ['route' => 'legal.cookies', 'label' => 'sitemap.cookies'],
        ];
        $pages = $defaults + $this->filter('jobic.sitemap.static.pages', $defaults, ['locale' => $this->locale()]);
        $links = [];
        foreach ($pages as $key => $page) {
            $name = is_array($page) ? ($page['route'] ?? null) : null;
            $route = is_string($name) ? Route::getRoutes()->getByName($name) : null;
            if (! $route || ! in_array('GET', $route->methods(), true) || $route->parameterNames()
                || ! is_string($page['label'] ?? null)
                || collect($route->gatherMiddleware())->contains(fn ($middleware) => is_string($middleware)
                    && preg_match('/^(auth(?::|$)|verified$|password\.confirm$)/', $middleware))) {
                Log::warning('Invalid sitemap static page registration.');
                continue;
            }
            $url = $this->absolute(route($name, [], false));
            $links[$url] ??= ['loc' => $url, 'label' => $page['label']];
        }

        return array_values($links);
    }

    /**
     * Build the request-local registry of public sitemap sources.
     *
     * @param list<array{loc: string, label: string}> $fixed
     *
     * @return array<string, array{label: string, count: callable, page: callable}>
     */
    public function sources(array $fixed): array
    {
        $locale = $this->locale();
        $fixedUrls = array_column($fixed, 'loc');
        $defaults = [
            'static' => [
                'label' => 'sitemap.fixed',
                'count' => fn () => count($fixed),
                'page' => fn (int $offset, int $limit) => array_slice($fixed, $offset, $limit),
            ],
        ];
        foreach (PostTypeRegistry::values() as $type) {
            if (PostTypeRegistry::for($type)->hasMenuLink()) {
                $query = fn () => $this->posts($type, $locale)->when($type === 'page', function (Builder $query) use ($fixedUrls): void {
                    $reserved = array_filter(PublicContentUrl::PAGE_SLUGS, fn ($slug) => in_array($this->absolute($slug), $fixedUrls, true));
                    $query->whereHas('slugRecord', fn ($slug) => $slug->whereNotIn('slug', $reserved));
                });
                $defaults['post-'.$type] = [
                    'label' => (string) PostTypeRegistry::getOption($type, 'label', $type),
                    'count' => fn () => $query()->count(),
                    'page' => fn (int $offset, int $limit) => $query()->with(['slugRecord', 'publicationStreams' => fn ($stream) => $stream->where('locale', '*')])
                        ->orderBy('id')->offset($offset)->limit($limit)->get()->map(fn (Post $post) => [
                            'id' => $post->id,
                            'loc' => $this->absolute(PublicContentUrl::for($post, absolute: false)),
                            'lastmod' => $post->publicationStreams->first()?->published_at,
                        ])->all(),
                ];
            }
        }
        if (Route::has('jobic.taxonomy-list.archive') && app(Runtime::class)->active(JobicTaxonomyList::class)) {
            foreach (['category', 'tag'] as $type) {
                $query = fn () => Taxonomy::query()->where('type', $type)->where('status', true)
                    ->whereHas('slugRecord', fn ($slug) => $slug->where('slug', '!=', ''));
                $defaults['taxonomy-'.$type] = [
                    'label' => 'sitemap.'.$type,
                    'count' => fn () => $query()->count(),
                    'page' => fn (int $offset, int $limit) => $query()->with('slugRecord')->orderBy('id')
                        ->offset($offset)->limit($limit)->get()->map(fn (Taxonomy $term) => [
                            'id' => $term->id,
                            'loc' => $this->absolute(route('jobic.taxonomy-list.archive', ['type' => $type, 'slug' => $term->slug], false)),
                            'lastmod' => $term->updated_at,
                        ])->all(),
                ];
            }
        }

        $sources = $defaults;
        foreach ($this->filter('jobic.sitemap.index.sources', $defaults, ['locale' => $locale]) as $key => $source) {
            if (array_key_exists($key, $defaults) && $source === $defaults[$key]) {
                continue;
            }
            if (! is_string($key) || ! preg_match('/\A[a-z][a-z0-9-]{0,63}\z/', $key) || isset($defaults[$key])
                || ! is_array($source) || ! is_string($source['label'] ?? null)
                || ! is_callable($source['count'] ?? null) || ! is_callable($source['page'] ?? null)) {
                Log::warning('Invalid sitemap source registration.');
                continue;
            }
            $sources[$key] = $source;
        }

        return $sources;
    }

    /**
     * Count the public entries and reject invalid source results.
     *
     * @param array<string, mixed> $source
     *
     * @return int
     * @throws \UnexpectedValueException
     */
    public function count(array $source): int
    {
        $count = ($source['count'])();
        if (! is_int($count) || $count < 0 || $count > 50000 * self::PAGE_SIZE) {
            throw new \UnexpectedValueException('Invalid sitemap source count.');
        }

        return $count;
    }

    /**
     * Read one page and validate entries after metadata filters.
     *
     * @param string $key
     * @param array<string, mixed> $source
     * @param int $page
     * @param int $total
     *
     * @return list<array<string, mixed>>
     * @throws \UnexpectedValueException
     */
    public function entries(string $key, array $source, int $page, int $total): array
    {
        $offset = ($page - 1) * self::PAGE_SIZE;
        $rows = ($source['page'])($offset, self::PAGE_SIZE);
        if (! is_array($rows) || count($rows) !== min(self::PAGE_SIZE, $total - $offset)) {
            throw new \UnexpectedValueException('Sitemap source page does not match its count.');
        }

        $entries = [];
        $locale = $this->locale();
        foreach ($rows as $row) {
            $loc = is_array($row) ? ($row['loc'] ?? null) : null;
            if (! $this->validUrl($loc) || isset($entries[$loc])) {
                Log::warning('Invalid or duplicate sitemap entry.', ['source' => $key]);
                continue;
            }

            $metadata = $this->filter('jobic.sitemap.entries.metadata', array_intersect_key($row, array_flip(['lastmod', 'images', 'alternates'])), [
                'source' => $key,
                'page' => $page,
                'id' => is_int($row['id'] ?? null) ? $row['id'] : null,
                'locale' => $locale,
            ]);
            $date = $metadata['lastmod'] ?? null;
            $lastmod = $date instanceof \DateTimeInterface
                ? \DateTimeImmutable::createFromInterface($date)->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM)
                : null;
            $submittedImages = is_array($metadata['images'] ?? null) ? $metadata['images'] : [];
            $submittedAlternates = is_array($metadata['alternates'] ?? null) ? $metadata['alternates'] : [];
            $images = array_filter($submittedImages, $this->validUrl(...));
            $alternates = array_filter($submittedAlternates, fn ($url, $language) => is_string($language)
                && preg_match('/\A(?:x-default|[a-z]{2}(?:-[A-Za-z0-9]{2,8})*)\z/', $language) && $url !== $loc && $this->validUrl($url), ARRAY_FILTER_USE_BOTH);
            if (($date !== null && $lastmod === null) || count($images) !== count($submittedImages) || count($alternates) !== count($submittedAlternates)) {
                Log::warning('Invalid sitemap entry metadata.', ['source' => $key]);
            }
            if ($alternates) {
                $alternates[$locale] = $loc;
            }
            // Bound optional metadata independently of the number of entries.
            $images = array_slice(array_values(array_unique($images)), 0, 1000);
            if (strlen(serialize([$images, $alternates])) > 12000) {
                Log::warning('Sitemap entry metadata exceeds its size budget.', ['source' => $key]);
                $images = $alternates = [];
            }

            $entries[$loc] = [
                'loc' => $loc, 'lastmod' => $lastmod, 'images' => $images, 'alternates' => $alternates,
                'label' => is_string($row['label'] ?? null) ? $row['label'] : null,
            ];
        }

        return array_values($entries);
    }

    /**
     * Apply the same eligibility query when counting and loading public posts.
     *
     * @param string $type
     * @param string $locale
     *
     * @return Builder<Post>
     */
    private function posts(string $type, string $locale): Builder
    {
        return Post::query()->where('type', $type)->published()->liveInLocale($locale)
            ->where(fn ($query) => $query->whereNull('password')->orWhere('password', ''))
            ->whereHas('slugRecord', fn ($slug) => $slug->where('slug', '!=', ''));
    }

    /**
     * Check that an extension URL belongs to the configured public origin.
     *
     * @param mixed $url
     *
     * @return bool
     */
    private function validUrl(mixed $url): bool
    {
        if (! is_string($url) || strlen($url) >= 2048 || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parts = parse_url($url);
        $origin = parse_url(config('app.url'));

        return in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            && ($parts['scheme'] ?? null) === ($origin['scheme'] ?? null)
            && strcasecmp($parts['host'] ?? '', $origin['host'] ?? '') === 0
            && ($parts['port'] ?? null) === ($origin['port'] ?? null)
            && ! isset($parts['user']) && ! isset($parts['pass']) && ! isset($parts['fragment']);
    }

    /**
     * Apply a sitemap filter with a safe fallback for a failed callback.
     *
     * @param string $hook
     * @param array<mixed> $value
     * @param array<string, mixed> $context
     *
     * @return array<mixed>
     */
    private function filter(string $hook, array $value, array $context): array
    {
        try {
            $result = Hooks::filter($hook, $value, $context);
            if (is_array($result)) {
                return $result;
            }
            Log::warning('Invalid sitemap hook return value.', ['hook' => $hook]);
        } catch (Throwable $error) {
            Log::warning('Sitemap hook failed.', ['hook' => $hook, 'exception' => $error::class]);
        }

        return $value;
    }
}
