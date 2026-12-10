<?php

declare(strict_types=1);

namespace App\Services\Users;

use App\Facades\Hooks;
use App\Http\Requests\Users\BulkRoleRequest;
use App\Models\User;
use App\Services\History\RecordHistory;
use App\Support\AdminAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use JobMetric\PackageCore\Output\Response;
use JobMetric\Rolix\Models\Role;

/** Add or remove one system role atomically across a selected group. */
final class BulkRoles
{
    /**
     * Preview or apply changes using the current memberships rather than replacing role sets.
     *
     * @param array<string, mixed> $input
     * @param User $actor
     *
     * @return Response
     */
    public function apply(array $input, User $actor): Response
    {
        $data = dto($input, BulkRoleRequest::class);
        $ids = array_map('intval', $data['ids']);
        $adding = $data['operation'] === 'add';
        $preview = (bool) ($data['preview'] ?? false);

        return DB::transaction(function () use ($data, $ids, $adding, $preview, $actor): Response {
            $users = User::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            if ($users->count() !== count($ids)) {
                throw ValidationException::withMessages(['ids' => __('users.missing')]);
            }
            $role = Role::query()->where('type', 'system')->lockForUpdate()->findOrFail($data['role_id']);
            $access = app(AdminAccess::class);
            if (!$access->allows($actor, 'admin')) {
                $grants = collect([$role])->merge($role->ancestors());
                abort_if($grants->contains(fn ($grant) => $grant->is_super || collect($grant->allow)->contains(
                    fn ($permission) => !$access->canDelegate($actor, $permission)
                )), 403);
                abort_if($users->contains(fn (User $user) => $access->allows($user, 'admin')), 403);
            }
            $changed = [];
            foreach ($users as $user) {
                $memberships = $user->memberships()->whereNull('memberable_type')->whereNull('memberable_id')
                    ->where(fn ($query) => $query->whereNull('expired_at')->orWhere('expired_at', '>', now()));
                $before = $memberships->pluck('role_id')->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
                if ($adding === in_array((int) $role->id, $before, true)) {
                    continue;
                }
                if (!$adding && $user->is($actor)) {
                    throw ValidationException::withMessages(['ids' => __('users.current_account')]);
                }
                $changed[] = ['id' => (int) $user->id, 'name' => $user->name];
                if ($preview) {
                    continue;
                }
                $context = ['id' => (int) $user->id, 'user_id' => (int) $actor->id, 'role_id' => (int) $role->id, 'operation' => $data['operation']];
                Hooks::action('jobic.users.bulk_roles.saving', $context);
                if ($adding) {
                    $user->assignRole($role);
                } else {
                    $user->removeRole($role);
                }
                $after = $adding ? [...$before, (int) $role->id] : array_values(array_diff($before, [(int) $role->id]));
                sort($after, SORT_NUMERIC);
                app(RecordHistory::class)->record('users', (int) $user->id, (int) $actor->id, 'update', ['role_ids' => $before], ['role_ids' => $after]);
                DB::afterCommit(fn () => Hooks::notify('jobic.users.bulk_roles.saved', $context));
            }

            return Response::make(true, __('users.bulk_roles_saved'), ['items' => $changed]);
        });
    }
}
