<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use JobMetric\Post\Services\WorkflowTransitionAccess;

/** Require a verified second factor for administrators assigned to protected roles. */
final class RoleTwoFactor
{
    /**
     * Determine whether a system role requires an authenticator.
     *
     * @param int $roleId
     *
     * @return bool
     */
    public function forRole(int $roleId): bool
    {
        return DB::table('role_security_policies')->where('role_id', $roleId)->exists();
    }

    /**
     * Save or remove a role's authenticator policy inside the caller's transaction.
     *
     * @param int $roleId
     * @param bool $required
     *
     * @return void
     */
    public function set(int $roleId, bool $required): void
    {
        if ($required) {
            DB::table('role_security_policies')->insertOrIgnore(['role_id' => $roleId]);
        } else {
            DB::table('role_security_policies')->where('role_id', $roleId)->delete();
        }
    }

    /**
     * Check active memberships and their inherited system roles.
     *
     * @param User $user
     *
     * @return bool
     */
    public function required(User $user): bool
    {
        $roles = app(WorkflowTransitionAccess::class)->roleIds($user);

        return $roles !== [] && DB::table('role_security_policies')->whereIn('role_id', $roles)->exists();
    }

    /**
     * Record successful enrollment or challenge for the current factor.
     *
     * @param User $user
     * @param Session $session
     *
     * @return void
     */
    public function verified(User $user, Session $session): void
    {
        $session->put('auth.verified_factor', $this->fingerprint($user));
    }

    /**
     * Resolve the action needed before this session may access the admin panel.
     *
     * @param User $user
     * @param Session $session
     *
     * @return string|null
     */
    public function pending(User $user, Session $session): ?string
    {
        if (!$this->required($user)) {
            return null;
        }
        if (!$user->two_factor_enabled_at || !$user->two_factor_secret) {
            return 'enroll';
        }

        return hash_equals($this->fingerprint($user), (string) $session->get('auth.verified_factor')) ? null : 'sign_in_again';
    }

    /**
     * Bind proof to the user and current authenticator without storing its secret in the session.
     *
     * @param User $user
     *
     * @return string
     */
    private function fingerprint(User $user): string
    {
        return hash_hmac('sha256', $user->id.':'.$user->two_factor_secret, (string) config('app.key'));
    }
}
