<?php

declare(strict_types=1);

namespace App\Services\Users;

use App\Facades\Hooks;
use App\Http\Requests\Users\RevokeSessionRequest;
use App\Models\User;
use App\Services\History\RecordHistory;
use App\Support\LocalizedDate;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use JobMetric\PackageCore\Output\Response;

/** Read and revoke database-backed browser sessions without exposing session IDs. */
final class BrowserSessions
{
    /**
     * Return active sessions for the requested account.
     *
     * @param User $user
     *
     * @return Response
     */
    public function listing(User $user): Response
    {
        if (config('session.driver') !== 'database') {
            return Response::make(true, __('account-activity.sessions_unavailable'), ['supported' => false, 'items' => []]);
        }

        $rows = $this->active($user)->latest('last_activity')->limit(100)->get(['id', 'ip_address', 'user_agent', 'last_activity']);

        return Response::make(true, '', ['supported' => true, 'items' => $rows->map(fn ($row) => [
            'reference' => $this->reference($row->id),
            'address' => $row->ip_address,
            'device' => Str::limit((string) $row->user_agent, 150),
            'date' => LocalizedDate::format(Carbon::createFromTimestamp($row->last_activity, config('app.timezone'))),
        ])]);
    }

    /**
     * Revoke one or all sessions for another account and invalidate remembered login.
     *
     * @param User $user
     * @param User $actor
     * @param array<string, mixed> $input
     *
     * @return Response
     */
    public function revoke(User $user, User $actor, array $input): Response
    {
        abort_unless(config('session.driver') === 'database', 409, __('account-activity.sessions_unavailable'));
        abort_if($user->is($actor), 403);
        $data = dto($input, RevokeSessionRequest::class);
        $query = $this->active($user);
        $reference = $data['reference'] ?? null;
        if ($reference) {
            $id = (clone $query)->pluck('id')->first(fn ($id) => hash_equals($this->reference($id), $reference));
            abort_unless($id, 404);
            $query->where('id', $id);
        }

        $context = ['user_id' => (int) $actor->id, 'target_id' => (int) $user->id, 'operation' => $reference ? 'revoke_one' : 'revoke_all'];
        $connection = $user->getConnection();
        $connection->transaction(function () use ($user, $query, $context, $connection): void {
            Hooks::action('jobic.users.sessions.saving', $context);
            $user->setRememberToken(Str::random(60));
            $user->save();
            $query->delete();
            app(RecordHistory::class)->recordAccountAction($context['target_id'], $context['user_id'], $context['operation']);
            $connection->afterCommit(fn () => Hooks::notify('jobic.users.sessions.saved', $context));
        });

        return Response::make(true, __('account-activity.sessions_revoked'));
    }

    /**
     * Build the current, account-scoped session query.
     *
     * @param User $user
     *
     * @return Builder
     */
    private function active(User $user): Builder
    {
        return DB::connection(config('session.connection'))->table(config('session.table'))
            ->where('user_id', $user->id)->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp);
    }

    /**
     * Derive a reference that cannot authenticate as the underlying session.
     *
     * @param string $id
     *
     * @return string
     */
    private function reference(string $id): string
    {
        return hash_hmac('sha256', 'jobic:browser-session:'.$id, (string) config('app.key'));
    }
}
