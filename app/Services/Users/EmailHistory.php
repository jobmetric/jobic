<?php

declare(strict_types=1);

namespace App\Services\Users;

use App\Models\User;
use App\Support\LocalizedDate;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use JobMetric\PackageCore\Output\Response;
use Throwable;

/** Track mail transport outcomes using recipient and delivery metadata only. */
final class EmailHistory
{
    public const KINDS = ['reset', 'invitation', 'other'];
    public const STATUSES = ['queued', 'accepted', 'failed', 'skipped', 'logged'];
    public const SUMMARY = ['total', 'accepted', 'queued', 'failed'];

    /**
     * Record an account mail attempt before dispatching it.
     *
     * @param string $recipient
     * @param string $kind
     * @param int|null $userId
     *
     * @return int
     */
    public function start(string $recipient, string $kind, ?int $userId = null): int
    {
        return DB::table('user_email_deliveries')->insertGetId([
            'user_id' => $userId,
            'recipient' => mb_strtolower($recipient),
            'kind' => $kind,
            'status' => 'queued',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Record a terminal outcome while keeping confirmed outcomes immutable.
     *
     * @param int|null $id
     * @param string $status
     *
     * @return void
     */
    public function finish(?int $id, string $status): void
    {
        if ($id === null) {
            return;
        }

        DB::table('user_email_deliveries')->where('id', $id)->where('status', 'queued')
            ->update(['status' => $status, 'updated_at' => now()]);
    }

    /**
     * Record transport acceptance for tracked mail and other registered account recipients.
     *
     * @param MessageSent $event
     *
     * @return void
     */
    public function sent(MessageSent $event): void
    {
        try {
            $transport = config('mail.mailers.'.($event->data['mailer'] ?? '').'.transport');
            $status = in_array($transport, ['log', 'array'], true) ? 'logged' : 'accepted';
            if (isset($event->data['jobicAccountDelivery'])) {
                $this->finish($event->data['jobicAccountDelivery'], $status);

                return;
            }

            $recipients = [];
            foreach ($event->sent->getEnvelope()->getRecipients() as $address) {
                $recipients[] = mb_strtolower($address->getAddress());
            }

            foreach (User::query()->whereIn(DB::raw('LOWER(email)'), array_unique($recipients))->get(['id', 'email']) as $user) {
                $this->finish($this->start($user->email, 'other', $user->id), $status);
            }
        } catch (Throwable $exception) {
            // A transport that already accepted a message must not receive it again because of a logging error.
            logger()->warning('Could not record account email transport outcome.', ['exception_type' => $exception::class]);
        }
    }

    /**
     * Return a filtered page of sanitized delivery records.
     *
     * @param array<string, mixed> $filters
     * @param User|null $account
     *
     * @return Response
     */
    public function listing(array $filters, ?User $account = null): Response
    {
        $query = DB::table('user_email_deliveries');
        if ($account) {
            $query->where(fn ($scope) => $scope->where('user_id', $account->id)
                ->orWhere(fn ($invite) => $invite->whereNull('user_id')->where('kind', 'invitation')
                    ->where('recipient', mb_strtolower($account->email))));
        }

        $totals = (clone $query)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        foreach (['kind', 'status'] as $field) {
            if (filled($filters[$field] ?? null)) {
                $query->where($field, $filters[$field]);
            }
        }
        if (filled($filters['search'] ?? null)) {
            $query->where('recipient', 'like', '%'.$filters['search'].'%');
        }

        $count = (clone $query)->count();
        $rows = $query->orderByDesc('id')->offset((int) ($filters['start'] ?? 0))->limit((int) ($filters['length'] ?? 10))
            ->get(['recipient', 'kind', 'status', 'created_at', 'updated_at'])->map(static fn ($row) => [
                'recipient' => $row->recipient,
                'kind' => __('email-history.kinds.'.$row->kind),
                'status' => __('email-history.statuses.'.$row->status),
                'status_code' => $row->status,
                'date' => LocalizedDate::format($row->created_at),
                'updated' => LocalizedDate::format($row->updated_at),
            ]);

        return Response::make(true, '', [
            'draw' => (int) ($filters['draw'] ?? 0),
            'recordsTotal' => (int) $totals->sum(),
            'recordsFiltered' => $count,
            'data' => $rows,
            'stats' => array_map(static fn ($status) => (int) ($status === 'total' ? $totals->sum() : $totals->get($status, 0)), self::SUMMARY),
        ]);
    }
}
