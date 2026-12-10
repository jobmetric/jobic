<?php

declare(strict_types=1);

namespace App\Services\Users;

use App\Facades\Hooks;
use App\Http\Requests\Users\RecoverAccountRequest;
use App\Models\User;
use App\Services\History\RecordHistory;
use App\Support\AdminAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JobMetric\PackageCore\Output\Response;
use Throwable;

/** Perform authorized recovery without disclosing passwords, codes or reset links. */
final class AccountRecovery
{
    /**
     * Dispatch the selected recovery operation for the target account.
     *
     * @param User $target
     * @param User $actor
     * @param array<string, mixed> $input
     *
     * @return Response
     */
    public function perform(User $target, User $actor, array $input): Response
    {
        $data = dto($input, RecoverAccountRequest::class);
        $access = app(AdminAccess::class);
        abort_if($access->allows($target, 'admin') && !$access->allows($actor, 'admin'), 403);
        $context = ['id' => (int) $target->id, 'user_id' => (int) $actor->id, 'operation' => $data['operation']];
        if ($data['operation'] === 'password_link') {
            Hooks::action('jobic.users.recovery.saving', $context);
            try {
                $status = Password::sendResetLink(['email' => $target->email]);
            } catch (Throwable) {
                return Response::make(false, __('users.recovery_mail_failed'), null, 503);
            }
            if ($status !== Password::RESET_LINK_SENT) {
                return Response::make(false, __('users.recovery_mail_failed'), null, 422);
            }
            app(RecordHistory::class)->recordAccountAction($context['id'], $context['user_id'], 'password_link_queued');
            Hooks::notify('jobic.users.recovery.saved', $context);

            return Response::make(true, __('users.recovery_link_sent'));
        }

        abort_if($target->is($actor), 403);
        if (!Hash::check($data['current_password'], $actor->getAuthPassword())) {
            throw ValidationException::withMessages(['current_password' => __('users.recovery_wrong_password')]);
        }

        return DB::transaction(function () use ($target, $context): Response {
            $locked = User::query()->lockForUpdate()->findOrFail($target->id);
            if (!$locked->two_factor_enabled_at && !$locked->two_factor_pending_at) {
                return Response::make(false, __('users.recovery_factor_absent'), null, 409);
            }
            Hooks::action('jobic.users.recovery.saving', $context);
            $locked->forceFill([
                'two_factor_secret' => null, 'two_factor_enabled_at' => null, 'two_factor_last_step' => null,
                'two_factor_pending_secret' => null, 'two_factor_pending_at' => null, 'two_factor_recovery_codes' => null,
                'remember_token' => Str::random(60),
            ])->save();
            app(RecordHistory::class)->recordAccountAction($context['id'], $context['user_id'], 'reset_two_factor');
            DB::afterCommit(fn () => Hooks::notify('jobic.users.recovery.saved', $context));

            return Response::make(true, __('users.recovery_factor_reset'));
        });
    }
}
