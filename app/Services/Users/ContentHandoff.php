<?php

declare(strict_types=1);

namespace App\Services\Users;

use App\Facades\Hooks;
use App\Http\Requests\Users\HandoffRequest;
use App\Http\Requests\Users\HandoffListRequest;
use App\Models\KanbanCardMeta;
use App\Models\User;
use App\Services\History\RecordHistory;
use App\Services\Posts\PostStateAccess;
use App\Support\AdminAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JobMetric\PackageCore\Output\Response;
use JobMetric\Post\Facades\PostTypeRegistry;
use JobMetric\Post\Models\Post;
use JobMetric\Post\Models\PostContentRevision;
use JobMetric\Post\Models\PostPublicationStream;

/** Transfer editorial responsibility while retaining the original revision history. */
final class ContentHandoff
{
    /**
     * Find posts that still depend on any of the specified accounts.
     *
     * @param list<int> $accounts
     *
     * @return Builder<Post>
     */
    public function pending(array $accounts): Builder
    {
        $post = new Post;
        $stream = (new PostPublicationStream)->getTable();
        $revision = (new PostContentRevision)->getTable();
        $meta = (new KanbanCardMeta)->getTable();
        $key = $post->qualifyColumn('id');

        return $post->newQuery()->where(function ($query) use ($accounts, $stream, $revision, $meta, $key): void {
            $query->whereExists(fn ($explicit) => $explicit->selectRaw('1')->from($meta.' as assigned')
                ->whereColumn('assigned.post_id', $key)->whereIn('assigned.assignee_id', $accounts))
                ->orWhere(function ($fallback) use ($accounts, $stream, $revision, $meta, $key): void {
                    $fallback->whereNotExists(fn ($explicit) => $explicit->selectRaw('1')->from($meta.' as assigned')
                        ->whereColumn('assigned.post_id', $key)->whereNotNull('assigned.assignee_id'))
                        ->whereExists(fn ($authored) => $authored->selectRaw('1')->from($stream.' as authored_stream')
                            ->whereColumn('authored_stream.post_id', $key)
                            ->whereExists(fn ($original) => $original->selectRaw('1')->from($revision.' as original_revision')
                                ->where('original_revision.id', '=', DB::table($revision.' as authored_revision')->select('id')
                                ->whereColumn('authored_revision.stream_id', 'authored_stream.id')
                                ->whereNotNull('created_by')->oldest('id')->limit(1))
                                ->whereIn('original_revision.created_by', array_map('strval', $accounts))));
                });
        });
    }

    /**
     * Summarize manageable content by type without projecting individual records.
     *
     * @param User $source
     * @param User $actor
     *
     * @return array{count: int, blocked: bool, types: array}
     */
    public function preview(User $source, User $actor): array
    {
        $pending = $this->pending([(int) $source->id]);
        $types = $this->visible(clone $pending, $actor)->selectRaw('type, COUNT(*) AS total')
            ->groupBy('type')->orderBy('type')->get()
            ->map(static fn ($row) => [
                'key' => $row->type,
                'label' => PostTypeRegistry::for($row->type)->getLabel() ?: $row->type,
                'count' => (int) $row->total,
            ])->all();
        $count = array_sum(array_column($types, 'count'));

        return [
            'count' => $count,
            'blocked' => $pending->count() > $count,
            'types' => $types,
        ];
    }

    /**
     * Return a bounded, searchable page of manageable content with its responsibility source.
     *
     * @param User $source
     * @param User $actor
     * @param array<string, mixed> $input
     *
     * @return Response
     */
    public function listing(User $source, User $actor, array $input): Response
    {
        $filters = dto($input, HandoffListRequest::class);
        $query = $this->visible($this->pending([(int) $source->id]), $actor);
        if (filled($filters['type'] ?? null)) {
            $query->where('type', $filters['type']);
        }
        if (filled($filters['search'] ?? null)) {
            $query->whereHas('translations', fn ($translation) => $translation->where('field', 'title')
                ->where('value', 'like', '%'.$filters['search'].'%'));
        }
        $posts = $query->with('translations')->orderBy('type')->orderBy('id')->paginate(15, page: $filters['page'] ?? 1);
        $assigned = KanbanCardMeta::query()->whereIn('post_id', $posts->pluck('id'))->where('assignee_id', $source->id)->pluck('post_id')->mapWithKeys(fn ($id) => [(int) $id => true]);

        return Response::make(true, '', [
            'items' => $posts->getCollection()->map(fn (Post $post) => [
                'id' => (int) $post->id,
                'type' => $post->type,
                'type_label' => PostTypeRegistry::for($post->type)->getLabel() ?: $post->type,
                'title' => $post->getTranslation('title', app()->getLocale()) ?: __('kanban.untitled'),
                'excerpt' => Str::limit(trim(strip_tags((string) $post->getTranslation('excerpt', app()->getLocale()))), 110),
                'responsibility' => __('users.'.($assigned->has((int) $post->id) ? 'handoff_assigned' : 'handoff_original')),
            ])->values()->all(),
            'page' => $posts->currentPage(),
            'pages' => $posts->lastPage(),
        ]);
    }

    /**
     * Scope a query to the types and workflow states the current operator can manage.
     *
     * @param Builder<Post> $query
     * @param User $actor
     *
     * @return Builder<Post>
     */
    private function visible(Builder $query, User $actor): Builder
    {
        return $query->where(function (Builder $where) use ($actor): void {
            $where->whereRaw('1 = 0');
            foreach (array_keys(PostTypeRegistry::all()) as $type) {
                $permission = PostTypeRegistry::for($type)->getManagePermission() ?? 'admin.content.posts.manage';
                if (app(AdminAccess::class)->allows($actor, $permission)) {
                    $where->orWhere(fn (Builder $posts) => app(PostStateAccess::class)
                        ->scopeVisible($posts->where('type', $type), $type, $actor));
                }
            }
        });
    }

    /**
     * Assign the selected dependent posts to an active account with appropriate content access.
     *
     * @param User $source
     * @param User $actor
     * @param array<string, mixed> $input
     *
     * @return Response
     */
    public function transfer(User $source, User $actor, array $input): Response
    {
        $values = dto($input, HandoffRequest::class);
        $recipientId = (int) $values['recipient'];
        $postIds = array_map('intval', $values['post_ids']);
        if ($recipientId === (int) $source->id) {
            throw ValidationException::withMessages(['recipient' => __('users.handoff_invalid')]);
        }

        return DB::transaction(function () use ($source, $actor, $recipientId, $postIds): Response {
            $users = User::query()->whereKey([$source->id, $recipientId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $recipient = $users->get($recipientId);
            abort_unless($users->has($source->id), 404);
            if (!$recipient?->status) {
                throw ValidationException::withMessages(['recipient' => __('users.handoff_invalid')]);
            }
            $posts = $this->pending([(int) $source->id])->whereKey($postIds)->orderBy('id')->lockForUpdate()->get();
            abort_unless($posts->count() === count($postIds), 409, __('users.handoff_stale'));
            foreach ($posts as $post) {
                abort_unless($this->canManage($actor, $post), 403);
                $view = PostTypeRegistry::for($post->type)->getViewPermission() ?? 'admin.content.posts.view';
                if (!app(AdminAccess::class)->allows($recipient, $view) || !app(PostStateAccess::class)->allows($post, $recipient)) {
                    throw ValidationException::withMessages(['recipient' => __('users.handoff_invalid')]);
                }
            }

            $context = ['id' => (int) $source->id, 'user_id' => (int) $actor->id, 'recipient_id' => $recipientId, 'post_ids' => $posts->modelKeys()];
            Hooks::action('jobic.users.handoff.saving', $context);
            foreach ($posts as $post) {
                $meta = KanbanCardMeta::query()->whereKey($post->id)->lockForUpdate()->first()
                    ?? new KanbanCardMeta(['post_id' => $post->id]);
                if ($meta->assignee_id && (int) $meta->assignee_id !== (int) $source->id) {
                    abort(409, __('users.conflict'));
                }
                $meta->fill(['assignee_id' => $recipientId, 'version' => ((int) $meta->version) + 1])->save();
            }
            app(RecordHistory::class)->recordAccountAction((int) $source->id, (int) $actor->id, 'content_handoff');
            DB::afterCommit(function () use ($context, $posts): void {
                Hooks::notify('jobic.users.handoff.saved', $context);
                foreach ($posts->pluck('type')->unique() as $type) app(\App\Support\KanbanRealtime::class)->changed($type);
            });

            return Response::make(true, __('users.handoff_saved'), ['post_ids' => $posts->modelKeys()]);
        });
    }

    /**
     * Check both the post type permission and the post's current workflow visibility.
     *
     * @param User $actor
     * @param Post $post
     *
     * @return bool
     */
    private function canManage(User $actor, Post $post): bool
    {
        if (!PostTypeRegistry::has($post->type)) {
            return false;
        }
        $permission = PostTypeRegistry::for($post->type)->getManagePermission() ?? 'admin.content.posts.manage';

        return app(AdminAccess::class)->allows($actor, $permission) && app(PostStateAccess::class)->allows($post, $actor);
    }
}
