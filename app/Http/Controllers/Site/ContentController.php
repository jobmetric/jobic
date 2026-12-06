<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\EditorRenderer;
use App\Support\Layouts\SiteThemes;
use App\Support\LocalizedDate;
use App\Support\Page;
use App\Support\PublicContentUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use JobMetric\Media\Models\Media;
use JobMetric\Post\Facades\PostTypeRegistry;
use JobMetric\Post\Models\Post;
use JobMetric\Post\Models\PostContentRevision;
use JobMetric\Post\Services\PostLifecycle;
use JobMetric\Url\Models\Url;

/** Render live content reached from a public menu. */
final class ContentController extends Controller
{
    /**
     * Render only the live snapshot for the website language.
     *
     * @param string $type
     * @param int $post
     * @param string $path
     * @param PostLifecycle $lifecycle
     *
     * @return View|RedirectResponse
     */
    public function __invoke(string $type, int $post, string $path, PostLifecycle $lifecycle): View|RedirectResponse
    {
        abort_unless(PostTypeRegistry::has($type) && PostTypeRegistry::for($type)->hasMenuLink(), 404);
        $record = Post::query()->findOrFail($post);
        if ($type === 'page' && $record->type === 'post'
            && in_array($path, PublicContentUrl::FORMER_EDITORIAL_PAGES, true)
            && $record->slug === $path && $record->getMetadata('jobic_demo_key') === $path) {
            return $this->render($record, $lifecycle, redirect: true);
        }
        abort_unless($record->type === $type, 404);
        $canonical = $type === 'page' && in_array($record->getFullUrl(), PublicContentUrl::PAGE_SLUGS, true);
        $legacy = $canonical && match ($path) {
            'jobic-demo-about' => $record->slug === 'about-us' && $record->getMetadata('jobic_demo_key') === 'about-page',
            'jobic-demo-contact' => $record->slug === 'contact-us' && $record->getMetadata('jobic_demo_key') === 'contact-page',
            default => false,
        };
        if (! $legacy && $record->getFullUrl() !== $path) {
            abort_unless(Url::onlyTrashed()
                ->ofUrlable($record->getMorphClass(), $record->id)
                ->where('full_url', $path)->exists(), 404);

            return $this->render($record, $lifecycle, redirect: true);
        }

        return $this->render($record, $lifecycle, $canonical || $type === 'post');
    }

    /**
     * Render a published blog article or redirect a previous slug.
     *
     * @param string $slug
     * @param PostLifecycle $lifecycle
     *
     * @return View|RedirectResponse
     */
    public function article(string $slug, PostLifecycle $lifecycle): View|RedirectResponse
    {
        $record = Post::query()->where('type', 'post')
            ->whereHas('slugRecord', fn ($query) => $query->where('slug', $slug))
            ->first();

        return $record !== null
            ? $this->render($record, $lifecycle)
            : $this->redirectHistoricalPath('blog/'.$slug, 'post', $lifecycle);
    }

    /**
     * Render a CMS page identified by its public slug or redirect a previous slug.
     *
     * @param string $slug
     * @param PostLifecycle $lifecycle
     *
     * @return View|RedirectResponse
     */
    public function page(string $slug, PostLifecycle $lifecycle): View|RedirectResponse
    {
        $record = Post::query()->where('type', 'page')
            ->whereHas('slugRecord', fn ($query) => $query->where('slug', $slug))
            ->first();

        return $record !== null
            ? $this->render($record, $lifecycle)
            : $this->redirectHistoricalPath($slug, 'page', $lifecycle);
    }

    /**
     * Resolve a previous public path from the package's URL history.
     *
     * @param string $path
     * @param string $type
     * @param PostLifecycle $lifecycle
     *
     * @return RedirectResponse
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    private function redirectHistoricalPath(string $path, string $type, PostLifecycle $lifecycle): RedirectResponse
    {
        $record = Url::onlyTrashed()->where('full_url', $path)
            ->whereHasMorph('urlable', Post::class, fn ($query) => $query->where('type', $type))
            ->latest('id')->first()?->urlable;
        abort_unless($record instanceof Post, 404);

        return $this->render($record, $lifecycle, redirect: true);
    }

    /**
     * Verify publication in the active language before rendering or redirecting.
     *
     * @param Post $record
     * @param PostLifecycle $lifecycle
     * @param bool $redirect
     *
     * @return View|RedirectResponse
     */
    private function render(Post $record, PostLifecycle $lifecycle, bool $redirect = false): View|RedirectResponse
    {
        abort_if(blank($record->slug) || filled($record->password), 404);
        Page::prepare('site-content', session()->get('site_locale'));
        $snapshot = $lifecycle->published($record, app()->getLocale());
        abort_if($snapshot === null, 404);
        if ($redirect) {
            $destination = PublicContentUrl::for($record);
            $query = request()->getQueryString();

            return redirect()->to($destination.($query === null ? '' : '?'.$query), 301);
        }
        Page::addStyle('css/site-home.css');
        Page::addStyle('css/sample-page.css');
        $content = $snapshot['content'];
        $coverId = collect($snapshot['shared']['media'] ?? [])->firstWhere('collection', 'base')['id'] ?? null;
        $cover = $coverId ? Media::query()->where('type', 'f')->where('collection', 'public')
            ->where('mime_type', 'like', 'image/%')->find($coverId) : null;

        return view('site.content', [
            'title' => (string) ($content['title'] ?? ''),
            'html' => app(EditorRenderer::class)->render($content['content'] ?? null),
            'article' => $record->type === 'post' ? $this->articleDetails($record, $snapshot) : null,
            'coverUrl' => $cover ? route('media.image.responsive', ['uuid' => $cover->uuid, 'w' => 1440, 'h' => 720]) : null,
        ] + app(SiteThemes::class)->pageChrome());
    }

    /**
     * Build a public byline from the original contributor and publication date.
     *
     * @param Post $record
     * @param array<string, mixed> $snapshot
     *
     * @return array{author: string, date: string|null, dateTime: string|null, excerpt: string}
     */
    private function articleDetails(Post $record, array $snapshot): array
    {
        $stream = PostContentRevision::query()->whereKey($snapshot['revision_id'])->value('stream_id');
        $authorId = $stream ? PostContentRevision::query()->where('stream_id', $stream)
            ->whereNotNull('created_by')->oldest('id')->value('created_by') : null;
        $author = $authorId ? User::query()->whereKey($authorId)->value('name') : null;
        $date = $record->published_at;
        if ($date === null && filled($snapshot['published_at'] ?? null)) {
            $date = Carbon::parse($snapshot['published_at'])->setTimezone(config('app.timezone'));
        }

        return [
            'author' => filled($author) ? $author : __('site.article.editorial_team'),
            'date' => LocalizedDate::format($date, withTime: false),
            'dateTime' => $date?->toIso8601String(),
            'excerpt' => trim((string) ($snapshot['content']['excerpt'] ?? '')),
        ];
    }
}
