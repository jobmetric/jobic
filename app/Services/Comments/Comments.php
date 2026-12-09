<?php

declare(strict_types=1);

namespace App\Services\Comments;

use App\Facades\Hooks;
use App\Http\Requests\Comments\ListRequest;
use App\Http\Requests\Comments\ModerationRequest;
use App\Models\User;
use App\Support\LocalizedDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use JobMetric\Comment\Models\Comment;
use JobMetric\Comment\Moderation;
use JobMetric\PackageCore\Output\Response;

/** Query and moderate comments within the actor's authorized content sources. */
final class Comments
{
    /** SQL expression for both legacy and moderated comments. */
    private const STATE = "COALESCE(m.state, CASE WHEN %s.approved_at IS NULL THEN 'pending' ELSE 'approved' END)";

    /**
     * Inject the source registry and package persistence.
     *
     * @param Sources $sources
     * @param Moderation $moderation
     *
     * @return void
     */
    public function __construct(private readonly Sources $sources, private readonly Moderation $moderation) {}

    /**
     * Return a bounded page of previews and counts for the authorized queue.
     *
     * @param User $actor
     * @param array<string, mixed> $input
     *
     * @return Response
     */
    public function listing(User $actor, array $input): Response
    {
        $data = dto($input, ListRequest::class);
        $sources = $this->sources->visible($actor);
        $query = $this->scope($sources);
        $table = $query->getModel()->getTable();
        $state = sprintf(self::STATE, $table);
        $counts = (clone $query)->selectRaw("$state AS state, COUNT(*) AS total")->groupByRaw($state)->pluck('total', 'state');
        if (filled($data['source'] ?? null)) {
            $source = $sources[$data['source']] ?? abort(404);
            $this->sources->constrain($query, $source);
        }
        if (filled($data['state'] ?? null)) {
            $query->whereRaw("$state = ?", [$data['state']]);
        }
        if (filled($data['author'] ?? null)) {
            $query->whereHas('user', fn (Builder $user) => $user->where('name', 'like', '%'.$data['author'].'%'));
        }
        if (isset($data['period'])) {
            $query->where($table.'.created_at', '>=', now()->subRealHours(24 * (int) $data['period']));
        }
        if (filled($data['search'] ?? null)) {
            $search = '%'.$data['search'].'%';
            $query->where(fn (Builder $searchQuery) => $searchQuery
                ->where($table.'.text', 'like', $search)->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $search)));
        }

        $direction = ($data['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc';
        $page = $query->select($table.'.*')->selectRaw("$state AS moderation_state, COALESCE(m.version, 0) AS moderation_version")
            ->with('user:id,name,avatar_preset,email')->orderBy($table.'.id', $direction)->paginate((int) ($data['length'] ?? 10), page: $data['page'] ?? 1);

        return Response::make(true, '', [
            'items' => $page->getCollection()->map(fn (Comment $comment) => $this->card($comment, $sources))->all(),
            'counts' => array_replace(array_fill_keys(Moderation::STATES, 0), $counts->map(fn ($count) => (int) $count)->all()),
            'page' => $page->currentPage(),
            'pages' => $page->lastPage(),
        ]);
    }

    /**
     * Read a full comment only within the authorized source scope.
     *
     * @param User $actor
     * @param int $id
     *
     * @return Response
     */
    public function detail(User $actor, int $id): Response
    {
        $sources = $this->sources->visible($actor);
        $query = $this->scope($sources);
        $table = $query->getModel()->getTable();
        $comment = $query->select($table.'.*')->with('user:id,name,avatar_preset,email')->findOrFail($id);
        $outcome = $this->moderation->outcome($comment);
        $comment->moderation_state = $outcome['state'];
        $comment->moderation_version = $outcome['version'];

        return Response::make(true, '', $this->card($comment, $sources) + ['text' => (string) $comment->text]);
    }

    /**
     * Lock all selected records, enforce their versions and persist atomically.
     *
     * @param User $actor
     * @param array<string, mixed> $input
     *
     * @return Response
     */
    public function change(User $actor, array $input): Response
    {
        $data = dto($input, ModerationRequest::class);
        $versions = array_column($data['items'], 'version', 'id');
        $ids = array_keys($versions);
        $sources = $this->sources->visible($actor);
        $model = new Comment;

        return $model->getConnection()->transaction(function () use ($model, $actor, $sources, $ids, $versions, $data): Response {
            $query = $this->scope($sources, join: false);
            $records = $query->whereKey($ids)->orderBy($model->getQualifiedKeyName())->lockForUpdate()->get();
            if ($records->count() !== count($ids)) {
                return Response::make(false, __('comments.unavailable'), null, 404);
            }
            $changed = [];
            foreach ($records as $record) {
                $outcome = $this->moderation->outcome($record);
                if ($outcome['version'] !== (int) $versions[$record->id]) {
                    return Response::make(false, __('comments.conflict'), null, 409);
                }
                if ($outcome['state'] !== $data['state']) {
                    $changed[] = $record;
                }
            }
            if ($changed !== []) {
                $context = ['ids' => array_map(fn (Comment $item) => (int) $item->id, $changed), 'state' => $data['state'], 'user_id' => (int) $actor->id];
                Hooks::action('jobic.comments.moderation.saving', $context);
                foreach ($changed as $record) {
                    $this->moderation->changeLocked($record, $data['state'], (int) $actor->id);
                }
                $model->getConnection()->afterCommit(fn () => Hooks::notify('jobic.comments.moderation.saved', $context));
            }

            return Response::make(true, __('comments.saved'));
        });
    }

    /**
     * Build the queue query from registered, authorized target subqueries.
     *
     * @param array<string, array<string, mixed>> $sources
     * @param bool $join
     *
     * @return Builder<Comment>
     */
    private function scope(array $sources, bool $join = true): Builder
    {
        $query = Comment::query();
        if ($join) {
            $query->leftJoin(Moderation::table().' AS m', 'm.comment_id', '=', $query->qualifyColumn('id'));
        }

        return $query->where(function (Builder $visibility) use ($sources): void {
            $visibility->whereRaw('1 = 0');
            foreach ($sources as $source) {
                $visibility->orWhere(fn (Builder $matches) => $this->sources->constrain($matches, $source));
            }
        });
    }

    /**
     * Project a safe localized preview with its authorized destination.
     *
     * @param Comment $comment
     * @param array<string, array<string, mixed>> $sources
     *
     * @return array<string, mixed>
     */
    private function card(Comment $comment, array $sources): array
    {
        $label = $title = __('comments.unavailable');
        $url = null;
        foreach ($sources as $source) {
            $query = ($source['targets'])();
            if ($query->getModel()->getMorphClass() !== $comment->commentable_type) {
                continue;
            }
            $target = $query->find($comment->commentable_id);
            if ($target instanceof Model) {
                $label = $source['label'];
                $title = ($source['title'])($target) ?: $label;
                $candidate = ($source['url'])($target);
                if (is_string($candidate) && in_array(parse_url($candidate, PHP_URL_SCHEME), ['http', 'https'], true)) {
                    $url = $candidate;
                }
                break;
            }
        }

        return [
            'id' => (int) $comment->id,
            'avatar' => $comment->user?->avatarUrl(),
            'author' => $comment->user?->name ?? __('comments.unknown_author'),
            'preview' => Str::limit((string) $comment->text, 240),
            'title' => $title,
            'source' => $label,
            'url' => $url,
            'datetime' => $comment->created_at?->toAtomString(),
            'date' => LocalizedDate::format($comment->created_at),
            'state' => $comment->moderation_state,
            'version' => (int) $comment->moderation_version,
        ];
    }
}
