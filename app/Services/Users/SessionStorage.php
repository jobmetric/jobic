<?php

declare(strict_types=1);

namespace App\Services\Users;

use App\Facades\Hooks;
use App\Http\Requests\Users\EnableSessionStorageRequest;
use App\Models\User;
use App\Support\Installation\Environment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use JobMetric\PackageCore\Output\Response;
use Throwable;

/** Enable the single supported storage driver for administrative session management. */
final class SessionStorage
{
    /**
     * Validate the acknowledged storage change, check the database, and update the environment.
     *
     * @param User $actor
     * @param array<string, mixed> $input
     * @param Environment $environment
     *
     * @return Response
     * @throws Throwable When a saving hook vetoes the change.
     */
    public function enable(User $actor, array $input, Environment $environment): Response
    {
        dto($input, EnableSessionStorageRequest::class);
        if (config('session.driver') === 'database') {
            return Response::make(true, __('account-activity.storage.already_enabled'));
        }

        $processDriver = app('jobic.session_driver_override');
        if ($processDriver !== false && $processDriver !== 'database') {
            return Response::make(false, __('account-activity.storage.overridden'), null, 409);
        }

        if (!$this->databaseReady()) {
            return Response::make(false, __('account-activity.storage.database_unavailable'), null, 409);
        }

        $context = ['user_id' => (int) $actor->id, 'driver' => 'database'];
        Hooks::action('jobic.settings.session_storage.saving', $context);
        try {
            $environment->write(['SESSION_DRIVER' => 'database']);
        } catch (Throwable) {
            return Response::make(false, __('account-activity.storage.write_failed'), null, 503);
        }
        Hooks::notify('jobic.settings.session_storage.saved', $context);

        return Response::make(true, __('account-activity.storage.enabled'));
    }

    /**
     * Check that the configured session table can actually be read and written.
     *
     * @return bool
     */
    private function databaseReady(): bool
    {
        try {
            $connection = DB::connection(config('session.connection'));
            $table = (string) config('session.table');
            $connection->transaction(function () use ($connection, $table): void {
                $id = Str::random(40);
                $sessions = $connection->table($table);
                $sessions->insert([
                    'id' => $id,
                    'user_id' => null,
                    'ip_address' => null,
                    'user_agent' => null,
                    'payload' => '',
                    'last_activity' => now()->timestamp,
                ]);
                $sessions->where('id', $id)->first(['id']);
                $sessions->where('id', $id)->update(['last_activity' => now()->timestamp]);
                $sessions->where('id', $id)->delete();
            });

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
