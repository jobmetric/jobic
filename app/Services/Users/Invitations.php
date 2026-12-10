<?php

declare(strict_types=1);

namespace App\Services\Users;

use App\Facades\Hooks;
use App\Http\Requests\Users\AcceptInvitationRequest;
use App\Http\Requests\Users\CancelInvitationsRequest;
use App\Http\Requests\Users\InvitationRequest;
use App\Http\Requests\Users\InvitationTableRequest;
use App\Models\User;
use App\Services\History\RecordHistory;
use App\Support\AdminAccess;
use App\Support\LocalizedDate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JobMetric\PackageCore\Output\Response;
use JobMetric\Rolix\Models\Role;
use Throwable;

/** Issue, cancel and redeem single-use account invitation links. */
final class Invitations
{
    /**
     * Return an invitation summary for the account's current email address.
     *
     * @param User $account
     *
     * @return array<string, string|null>|null
     */
    public function forAccount(User $account): ?array
    {
        $row = DB::table('user_invitations as invite')
            ->leftJoin((new Role)->getTable().' as role', 'invite.role_id', '=', 'role.id')
            ->leftJoin('users as sender', 'invite.invited_by', '=', 'sender.id')
            ->where('invite.email', Str::lower($account->email))
            ->first(['invite.created_at', 'invite.expires_at', 'invite.accepted_at', 'invite.revoked_at', 'role.name as role', 'sender.name as sender']);
        if (!$row) {
            return null;
        }

        $state = match (true) {
            $row->accepted_at !== null => 'accepted',
            $row->revoked_at !== null => 'cancelled',
            $row->expires_at <= now()->toDateTimeString() => 'expired',
            default => 'pending',
        };

        return [
            'status' => __('invitations.states.'.$state),
            'role' => $row->role,
            'sender' => $row->sender,
            'created' => LocalizedDate::format($row->created_at),
            'expires' => LocalizedDate::format($row->expires_at),
            'accepted' => LocalizedDate::format($row->accepted_at),
        ];
    }

    /**
     * Return invitation rows and counts without exposing tokens.
     *
     * @param array<string, mixed> $input
     *
     * @return Response
     */
    public function listing(array $input): Response
    {
        $filters = dto($input, InvitationTableRequest::class);
        $status = "CASE WHEN invite.accepted_at IS NOT NULL THEN 'accepted' WHEN invite.revoked_at IS NOT NULL THEN 'cancelled' WHEN invite.expires_at <= ? THEN 'expired' ELSE 'pending' END";
        $base = DB::table('user_invitations as invite')->leftJoin((new Role)->getTable().' as role', 'invite.role_id', '=', 'role.id')
            ->select('invite.id', 'invite.email', 'invite.expires_at', 'role.name as role')
            ->selectRaw($status.' as status', [now()]);
        $query = DB::query()->fromSub($base, 'invitations');
        $stats = (clone $query)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }
        if (filled($filters['search'] ?? null)) {
            $query->where('email', 'like', '%'.$filters['search'].'%');
        }
        $count = (clone $query)->count();
        $rows = $query->latest('id')->offset((int) ($filters['start'] ?? 0))->limit((int) ($filters['length'] ?? 10))->get();

        return Response::make(true, '', [
            'draw' => (int) ($filters['draw'] ?? 0), 'recordsTotal' => (int) $stats->sum(), 'recordsFiltered' => $count,
            'stats' => array_map(static fn ($state) => (int) $stats->get($state, 0), ['pending', 'accepted', 'expired', 'cancelled']),
            'data' => $rows->map(static fn ($row) => [
                'id' => (int) $row->id, 'email' => $row->email, 'role' => $row->role,
                'status' => __('invitations.states.'.$row->status), 'state' => $row->status,
                'date' => LocalizedDate::format($row->expires_at),
            ]),
        ]);
    }

    /**
     * Create an invitation or rotate the link for an existing invitation.
     *
     * @param User $actor
     * @param array<string, mixed> $input
     * @param int|null $id
     *
     * @return Response
     */
    public function issue(User $actor, array $input, ?int $id = null): Response
    {
        $token = Str::random(64);
        $context = ['user_id' => (int) $actor->id, 'operation' => $id ? 'resend' : 'create'];
        try {
            [$recordId, $email] = DB::transaction(function () use ($actor, $input, $id, $token, $context): array {
                if ($id) {
                    $current = DB::table('user_invitations')->where('id', $id)->lockForUpdate()->first();
                    abort_unless($current && !$current->accepted_at && !$current->revoked_at, 404);
                    $input = ['email' => $current->email, 'role_id' => $current->role_id];
                }
                $data = dto($input, InvitationRequest::class);
                $email = Str::lower($data['email']);
                $this->allowedRole((int) $data['role_id'], $actor);
                if (User::query()->where('email', $email)->exists()) {
                    throw ValidationException::withMessages(['email' => __('users.duplicate')]);
                }

                if (!$id) {
                    $previous = DB::table('user_invitations')->where('email', $email)->lockForUpdate()->first();
                    if ($previous && !$previous->revoked_at && !$previous->accepted_at && $previous->expires_at > now()->toDateTimeString()) {
                        throw ValidationException::withMessages(['email' => __('invitations.duplicate')]);
                    }
                    $id = $previous?->id;
                }
                Hooks::action('jobic.users.invitations.saving', $context + ['id' => $id]);
                $values = [
                    'email' => $email, 'role_id' => $data['role_id'], 'invited_by' => $actor->id,
                    'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(7),
                    'updated_at' => now(),
                    'accepted_at' => null, 'revoked_at' => null,
                ];
                if ($id) {
                    DB::table('user_invitations')->where('id', $id)->update($values);
                } else {
                    $id = DB::table('user_invitations')->insertGetId($values + ['created_at' => now()]);
                }
                DB::afterCommit(fn () => Hooks::notify('jobic.users.invitations.saved', $context + ['id' => $id]));

                return [$id, $email];
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('invitations.duplicate')]);
        }

        $history = app(EmailHistory::class);
        $delivery = $history->start($email, 'invitation', User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->value('id'));
        try {
            $link = route('invitation.accept', $token);
            $result = Mail::send(
                ['raw' => __('invitations.mail_body', ['link' => $link])],
                ['jobicAccountDelivery' => $delivery],
                fn ($message) => $message->to($email)->subject(__('invitations.mail_subject'))
            );
            if (!$result) {
                $history->finish($delivery, 'skipped');
            }
        } catch (Throwable) {
            $history->finish($delivery, 'failed');
            app(RecordHistory::class)->recordAccountAction($recordId, (int) $actor->id, 'invite_delivery_failed', true);
            return Response::make(false, __('invitations.delivery_failed'), ['id' => $recordId], 503);
        }

        app(RecordHistory::class)->recordAccountAction($recordId, (int) $actor->id, $id ? 'invite_resent' : 'invite_sent', true);

        return Response::make(true, __('invitations.sent'), ['id' => $recordId]);
    }

    /**
     * Invalidate one unused invitation.
     *
     * @param User $actor
     * @param int $id
     *
     * @return Response
     */
    public function cancel(User $actor, int $id): Response
    {
        $context = ['user_id' => (int) $actor->id, 'id' => $id, 'operation' => 'cancel'];
        DB::transaction(function () use ($id, $context): void {
            $query = DB::table('user_invitations')->where('id', $id)->whereNull('accepted_at')->whereNull('revoked_at');
            abort_unless($query->lockForUpdate()->first(), 404);
            Hooks::action('jobic.users.invitations.saving', $context);
            $query->update(['revoked_at' => now(), 'updated_at' => now()]);
            app(RecordHistory::class)->recordAccountAction($id, $context['user_id'], 'invite_cancelled', true);
            DB::afterCommit(fn () => Hooks::notify('jobic.users.invitations.saved', $context));
        });

        return Response::make(true, __('invitations.cancelled'));
    }

    /**
     * Cancel the entire selection atomically in a consistent lock order.
     *
     * @param User $actor
     * @param array<string, mixed> $input
     *
     * @return Response
     */
    public function cancelSelected(User $actor, array $input): Response
    {
        $ids = array_map('intval', dto($input, CancelInvitationsRequest::class)['ids']);
        sort($ids, SORT_NUMERIC);
        DB::transaction(function () use ($actor, $ids): void {
            foreach ($ids as $id) {
                $this->cancel($actor, $id);
            }
        });

        return Response::make(true, __('invitations.bulk_cancelled'));
    }

    /**
     * Confirm that an unused link exists without returning the invitee address.
     *
     * @param string $token
     *
     * @return bool
     */
    public function available(string $token): bool
    {
        return DB::table('user_invitations')->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())->exists();
    }

    /**
     * Redeem the token exactly once and create an email-verified account.
     *
     * @param string $token
     * @param array<string, mixed> $input
     * @param Users $users
     *
     * @return Response
     */
    public function accept(string $token, array $input, Users $users): Response
    {
        $data = dto($input, AcceptInvitationRequest::class);

        return DB::transaction(function () use ($token, $data, $users): Response {
            $row = DB::table('user_invitations')->where('token_hash', hash('sha256', $token))
                ->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())->lockForUpdate()->first();
            abort_unless($row, 404);
            $actor = User::query()->find($row->invited_by);
            abort_unless($actor?->status && app(AdminAccess::class)->allows($actor, 'admin.users.manage')
                && app(AdminAccess::class)->allows($actor, 'admin.invitations.manage'), 404);
            $this->allowedRole((int) $row->role_id, $actor);
            $context = ['user_id' => (int) $actor->id, 'id' => (int) $row->id, 'operation' => 'accept'];
            Hooks::action('jobic.users.invitations.saving', $context);
            $result = $users->saveRecord($data + ['email' => $row->email, 'status' => true, 'role_ids' => [$row->role_id]], null, (int) $actor->id);
            if (!$result->ok) {
                return $result;
            }
            $account = User::query()->where('email', $row->email)->firstOrFail();
            $account->forceFill(['email_verified_at' => now()])->save();
            DB::table('user_invitations')->where('id', $row->id)->update(['accepted_at' => now(), 'updated_at' => now()]);
            app(RecordHistory::class)->recordAccountAction((int) $row->id, (int) $account->id, 'invite_accepted', true);
            DB::afterCommit(fn () => Hooks::notify('jobic.users.invitations.saved', $context));

            return Response::make(true, __('invitations.accepted'));
        });
    }

    /**
     * Prevent invitations into super roles unless the inviter is a super user.
     *
     * @param int $id
     * @param User $actor
     *
     * @return void
     */
    private function allowedRole(int $id, User $actor): void
    {
        $role = Role::query()->where('type', 'system')->find($id);
        if (!$role || ($role->is_super && !app(AdminAccess::class)->allows($actor, 'admin'))) {
            throw ValidationException::withMessages(['role_id' => __('invitations.invalid_role')]);
        }
    }
}
