<?php

declare(strict_types=1);

namespace App\Services\Users;

use App\Http\Requests\Users\ActivityRequest;
use App\Models\User;
use App\Support\LocalizedDate;
use Illuminate\Support\Facades\DB;
use JobMetric\PackageCore\Output\Response;
use JobMetric\Rolix\Models\Role;

/** Combine existing authentication events and administrative record history. */
final class AccountActivity
{
    /**
     * Return a bounded, filtered page without credential or change payloads.
     *
     * @param array<string, mixed> $input
     * @param User|null $account
     *
     * @return Response
     */
    public function listing(array $input, ?User $account = null): Response
    {
        $filters = dto($input, ActivityRequest::class);
        $since = now()->subDays((int) ($filters['days'] ?? 30));

        $logins = DB::table('login_events as event')
            ->leftJoin('users as account', 'event.user_id', '=', 'account.id')
            ->where('event.created_at', '>=', $since)
            ->select('event.id', 'event.created_at', 'account.name as actor', 'account.email as actor_email', 'account.id as subject_id', 'account.name as subject', 'account.email as subject_email')
            ->selectRaw("CASE WHEN event.successful THEN 'login_success' ELSE 'login_failure' END AS event_type, NULL AS operation");

        $changes = DB::table('record_changes as event')
            ->leftJoin('users as account', 'event.user_id', '=', 'account.id')
            ->leftJoin('user_invitations as invite', fn ($join) => $join->on('event.record_id', '=', 'invite.id')->where('event.resource', 'invitation_security'))
            ->leftJoin('users as invited_user', 'invite.email', '=', 'invited_user.email')
            ->leftJoin('users as target_user', fn ($join) => $join->on('event.record_id', '=', 'target_user.id')->whereIn('event.resource', ['users', 'user_security']))
            ->leftJoin((new Role)->getTable().' as target_role', fn ($join) => $join->on('event.record_id', '=', 'target_role.id')->where('event.resource', 'roles'))
            ->whereIn('event.resource', ['users', 'roles', 'user_security', 'invitation_security'])
            ->where('event.created_at', '>=', $since)
            ->select('event.id', 'event.created_at', 'account.name as actor', 'account.email as actor_email')
            ->selectRaw("CASE WHEN event.resource = 'invitation_security' THEN invited_user.id ELSE event.record_id END as subject_id")
            ->selectRaw('COALESCE(target_user.name, target_role.name, invited_user.name) as subject, COALESCE(target_user.email, invite.email) as subject_email')
            ->addSelect('event.resource as event_type', 'event.operation');

        if ($account) {
            $logins->where(fn ($query) => $query->where('event.user_id', $account->id)
                ->orWhere(fn ($anonymous) => $anonymous->whereNull('event.user_id')->where('event.email', $account->email)));
            $changes->where(fn ($query) => $query->where('event.user_id', $account->id)
                ->orWhere(fn ($target) => $target->whereIn('event.resource', ['users', 'user_security'])->where('event.record_id', $account->id))
                ->orWhere('invited_user.id', $account->id));
        }

        $events = DB::query()->fromSub($logins->unionAll($changes), 'activity');
        $stats = (clone $events)->selectRaw('event_type, COUNT(*) AS total')->groupBy('event_type')->pluck('total', 'event_type');
        if (filled($filters['event'] ?? null)) {
            $events->where('event_type', $filters['event']);
        }
        if (filled($filters['search'] ?? null)) {
            $search = '%'.$filters['search'].'%';
            $events->where(fn ($query) => $query->where('actor', 'like', $search)->orWhere('actor_email', 'like', $search)
                ->orWhere('subject', 'like', $search)->orWhere('subject_email', 'like', $search));
        }

        $count = (clone $events)->count();
        $rows = $events->orderByDesc('created_at')->orderBy('event_type')->orderByDesc('id')
            ->offset((int) ($filters['start'] ?? 0))->limit((int) ($filters['length'] ?? 10))
            ->get(['event_type', 'operation', 'actor', 'subject', 'subject_id', 'created_at'])
            ->map(static fn ($row) => [
                'event' => __('account-activity.events.'.$row->event_type),
                'operation' => $row->operation && \Illuminate\Support\Facades\Lang::has('account-activity.operations.'.$row->operation)
                    ? __('account-activity.operations.'.$row->operation) : '',
                'actor' => $row->actor,
                'subject' => $row->subject ?? ($row->subject_id ? '#'.$row->subject_id : null),
                'date' => LocalizedDate::format($row->created_at),
            ]);

        return Response::make(true, '', [
            'draw' => (int) ($filters['draw'] ?? 0),
            'recordsTotal' => (int) $stats->sum(),
            'recordsFiltered' => $count,
            'data' => $rows,
            'stats' => array_map(static fn ($type) => (int) $stats->get($type, 0), ActivityRequest::TYPES),
        ]);
    }
}
