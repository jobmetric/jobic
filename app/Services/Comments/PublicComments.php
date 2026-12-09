<?php

declare(strict_types=1);

namespace App\Services\Comments;

use App\Facades\Hooks;
use App\Http\Requests\Comments\SubmitRequest;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;
use JobMetric\Comment\Models\Comment;
use JobMetric\Comment\Moderation;
use JobMetric\PackageCore\Output\Response;
use JobMetric\Post\Facades\PostTypeRegistry;
use JobMetric\Post\Models\Post;
use JobMetric\Post\Services\PostLifecycle;

/** Apply the current live publication rules to anonymous reads and signed-in submissions. */
final class PublicComments
{
    /**
     * Determine whether a post accepts comments in the rendered language.
     *
     * @param Post $post
     * @param array<string, mixed>|null $snapshot
     *
     * @return bool
     */
    public function open(Post $post, ?array $snapshot): bool
    {
        $shared = $snapshot['shared'] ?? [];
        $enabled = array_key_exists('comment_status', $shared) ? $shared['comment_status'] : $post->comment_status;

        return $snapshot !== null && ! $post->trashed() && ! filled($post->password) && filled($post->slug)
            && ! in_array($post->status, ['disabled', 'archive'], true)
            && PostTypeRegistry::has($post->type) && PostTypeRegistry::for($post->type)->hasComments()
            && PostTypeRegistry::for($post->type)->hasMenuLink()
            && (bool) $enabled
            && filled($snapshot['published_at'] ?? null)
            && ! \Illuminate\Support\Carbon::parse($snapshot['published_at'])->isFuture();
    }

    /**
     * Load the approved root comments for the exact post.
     *
     * @param Post $post
     *
     * @return Paginator
     */
    public function approved(Post $post): Paginator
    {
        return Comment::query()->whereMorphedTo('commentable', $post)->whereNull('parent_id')
            ->approved()->with('user:id,name')->latest('id')->simplePaginate(12, pageName: 'comment_page')
            ->fragment('comments');
    }

    /**
     * Persist a pending comment and emit only safe hook context.
     *
     * @param Post $post
     * @param User $actor
     * @param array<string, mixed> $input
     * @param string $locale
     *
     * @return Response
     */
    public function submit(Post $post, User $actor, array $input, string $locale): Response
    {
        $data = dto($input, SubmitRequest::class);

        return $post->getConnection()->transaction(function () use ($post, $actor, $data, $locale): Response {
            $locked = $post->newQuery()->whereKey($post->id)->lockForUpdate()->firstOrFail();
            abort_unless($this->open($locked, app(PostLifecycle::class)->published($locked, $locale)), 404);

            $context = ['post_id' => (int) $locked->id, 'type' => $locked->type, 'user_id' => (int) $actor->id];
            Hooks::action('jobic.comments.submission.saving', $context);
            $comment = app(Moderation::class)->submit($locked, $data['text'], (int) $actor->id);
            $context['id'] = (int) $comment->id;
            $locked->getConnection()->afterCommit(fn () => Hooks::notify('jobic.comments.submission.saved', $context));

            return Response::make(true, __('comments.received'), null, 201);
        });
    }
}
