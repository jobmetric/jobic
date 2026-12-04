<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\EditorRenderer;
use App\Support\Page;
use Illuminate\Contracts\View\View;
use JobMetric\Post\Facades\PostTypeRegistry;
use JobMetric\Post\Models\Post;
use JobMetric\Post\Services\PostLifecycle;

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
     * @return View
     */
    public function __invoke(string $type, int $post, string $path, PostLifecycle $lifecycle): View
    {
        Page::prepare('site-content', session()->get('site_locale'));
        abort_unless(PostTypeRegistry::has($type) && PostTypeRegistry::for($type)->hasMenuLink(), 404);
        $record = Post::query()->where('type', $type)->findOrFail($post);
        abort_if(blank($record->slug) || filled($record->password) || $record->getFullUrl() !== $path, 404);
        $snapshot = $lifecycle->published($record, app()->getLocale());
        abort_if($snapshot === null, 404);
        $content = $snapshot['content'];

        return view('site.content', [
            'title' => (string) ($content['title'] ?? ''),
            'html' => app(EditorRenderer::class)->render($content['content'] ?? null),
        ]);
    }
}
