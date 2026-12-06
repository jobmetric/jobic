<?php

declare(strict_types=1);

namespace App\Support;

use JobMetric\Post\Models\Post;

/** Generate public links for CMS content. */
final class PublicContentUrl
{
    public const PAGE_SLUGS = ['about-us', 'contact-us'];
    public const FORMER_EDITORIAL_PAGES = ['digital-studio', 'editorial-guide'];

    /**
     * Generate the canonical URL for a linkable post.
     *
     * @param Post $post
     * @param bool $absolute
     *
     * @return string
     */
    public static function for(Post $post, bool $absolute = true): string
    {
        $path = $post->getFullUrl();

        if ($post->type === 'post') {
            return route('site.blog.article', ['slug' => $post->slug], $absolute);
        }

        return $post->type === 'page' && in_array($path, self::PAGE_SLUGS, true)
            ? route('site.page', ['slug' => $path], $absolute)
            : route('site.content', ['type' => $post->type, 'post' => $post->id, 'path' => $path], $absolute);
    }
}
