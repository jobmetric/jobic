<?php

declare(strict_types=1);

namespace App\Services\Comments;

use App\Facades\Hooks;
use App\Models\User;
use App\Services\Posts\PostStateAccess;
use App\Support\AdminAccess;
use App\Support\PublicContentUrl;
use Illuminate\Database\Eloquent\Builder;
use JobMetric\Post\Facades\PostTypeRegistry;
use JobMetric\Post\Models\Post;

/** Resolve trusted comment sources and their per-content permissions. */
final class Sources
{
    /**
     * Resolve source definitions registered by the core or trusted providers.
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        $sources = [];
        foreach (PostTypeRegistry::values() as $type) {
            $definition = PostTypeRegistry::for($type);
            if (! $definition->hasComments()) {
                continue;
            }

            $sources[$type] = [
                'label' => $definition->getLabel(),
                'permissions' => array_values(array_filter([$definition->getViewPermission(), $definition->getManagePermission()])),
                'targets' => fn (User $actor) => app(PostStateAccess::class)
                    ->scopeVisible(Post::withTrashed()->where('type', $type), $type, $actor),
                'title' => fn (Post $post) => $post->getTranslation('title', app()->getLocale()) ?: $post->slug,
                'url' => fn (Post $post) => $post->trashed() || ! $post->slug || ! $definition->hasMenuLink()
                    || filled($post->password) || ! $post->published()->whereKey($post->id)->exists()
                    ? null : PublicContentUrl::for($post),
            ];
        }

        $registered = Hooks::filter('jobic.comments.sources', $sources);
        if (! is_array($registered)) {
            return $sources;
        }

        return array_filter($registered, static fn ($source, $key): bool => is_string($key)
            && preg_match('/\A[a-z][a-z0-9._-]{0,99}\z/', $key)
            && is_array($source) && is_string($source['label'] ?? null)
            && is_array($source['permissions'] ?? null) && $source['permissions'] !== []
            && count(array_filter($source['permissions'], 'is_string')) === count($source['permissions'])
            && is_callable($source['targets'] ?? null) && is_callable($source['title'] ?? null)
            && is_callable($source['url'] ?? null), ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Limit comment sources to content the current moderator may read.
     *
     * @param User $actor
     *
     * @return array<string, array<string, mixed>>
     */
    public function visible(User $actor): array
    {
        $sources = array_filter($this->all(), fn (array $source): bool => app(AdminAccess::class)
            ->allowsAny($actor, $source['permissions']));

        return array_map(function (array $source) use ($actor): array {
            $targets = $source['targets'];
            $source['targets'] = fn () => $targets($actor);

            return $source;
        }, $sources);
    }

    /**
     * Restrict comments to the morph class and target IDs of a source.
     *
     * @param Builder $comments
     * @param array<string, mixed> $source
     *
     * @return void
     */
    public function constrain(Builder $comments, array $source): void
    {
        $targets = ($source['targets'])();
        $model = $targets->getModel();
        $comments->where($comments->qualifyColumn('commentable_type'), $model->getMorphClass())
            ->whereIn($comments->qualifyColumn('commentable_id'), $targets->select($model->getQualifiedKeyName()));
    }
}
