<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use App\Services\Settings\DynamicSettings;
use App\Support\Permissions\PermissionRegistry;

/**
 * Resolve hierarchical CMS permissions from effective Rolix grants and denials.
 */
readonly class AdminAccess
{
    /**
     * Create the centralized CMS access decision service.
     *
     * @param PermissionRegistry $permissions
     *
     * @return void
     */
    public function __construct(private PermissionRegistry $permissions)
    {
    }

    /**
     * Resolve the first useful administration route available to a user.
     *
     * @param User|null $user
     *
     * @return string
     */
    public function landingRoute(?User $user): string
    {
        return $this->landingDefinition($user)['route'];
    }

    /**
     * Resolve route parameters for the user's first authorized CMS destination.
     *
     * @param User|null $user
     *
     * @return array<string, scalar>
     */
    public function landingParameters(?User $user): array
    {
        return $this->landingDefinition($user)['parameters'];
    }

    /**
     * Determine whether a user may use one CMS permission key.
     *
     * @param User|null $user
     * @param string $permission
     *
     * @return bool
     */
    public function allows(?User $user, string $permission): bool
    {
        if ($user === null) {
            return false;
        }

        $permissions = $user->getPermissions();

        if ($this->matches($permission, $permissions['deny'])) {
            return false;
        }

        return $this->matches($permission, $permissions['allow']);
    }

    /**
     * Determine whether a user may use at least one CMS permission key.
     *
     * @param User|null $user
     * @param array<int, string> $permissions
     *
     * @return bool
     */
    public function allowsAny(?User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->allows($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Explain registered CMS access with the same matching and deny precedence as routes.
     *
     * @param User $user
     *
     * @return list<array{key: string, label: string, decision: string, sources: array}>
     */
    public function explain(User $user): array
    {
        $sources = $user->adminPermissionSources();
        $permissions = $user->getPermissions();
        $result = [];
        foreach ($this->permissions->labels() as $key => $label) {
            $decision = $this->matches($key, $permissions['deny']) ? 'denied' : ($this->allows($user, $key) ? 'allowed' : 'missing');
            $reasons = [];
            foreach ($sources as $source) {
                foreach (['allow', 'deny'] as $type) {
                    foreach ($source[$type] as $entry) {
                        if ($this->matches($key, [$entry])) {
                            $reasons[] = ['name' => $source['name'], 'kind' => $source['kind'], 'rule' => $entry, 'type' => $type];
                        }
                    }
                }
            }
            $result[] = ['key' => $key, 'label' => __($label), 'decision' => $decision, 'sources' => $reasons];
        }

        return $result;
    }

    /**
     * Verify the administrator can delegate every registered permission covered by a grant.
     *
     * @param User $actor
     * @param string $grant
     *
     * @return bool
     */
    public function canDelegate(User $actor, string $grant): bool
    {
        if ($grant === '*' || !$this->allows($actor, str_ends_with($grant, '.*') ? substr($grant, 0, -2) : $grant)) {
            return false;
        }
        foreach (array_keys($this->permissions->labels()) as $key) {
            if ($this->matches($key, [$grant]) && !$this->allows($actor, $key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve the permission key protecting a settings section.
     *
     * @param string $section
     *
     * @return string
     */
    public function settingsPermission(string $section): string
    {
        $permission = 'admin.settings.' . strtolower($section);

        return $this->permissions->has($permission) ? $permission : 'admin.settings';
    }

    /**
     * Build the permission protecting one discovered settings form.
     *
     * @param string $application
     * @param string $key
     *
     * @return string
     */
    public function dynamicSettingsPermission(string $application, string $key): string
    {
        return app(DynamicSettings::class)->permission($application, $key);
    }

    /**
     * Determine whether a user can access any registered permission in a namespace.
     *
     * @param User|null $user
     * @param string $prefix
     *
     * @return bool
     */
    public function allowsAnyRegistered(?User $user, string $prefix): bool
    {
        $permissions = $this->permissions->beneath($prefix);
        if ($prefix === 'admin.settings') {
            foreach (app(DynamicSettings::class)->descriptors() as $descriptor) {
                $permissions[] = $descriptor['permission'];
            }
        }

        return $this->allowsAny($user, array_values(array_unique($permissions)));
    }

    /**
     * Resolve the first registered landing definition allowed for a user.
     *
     * @param User|null $user
     *
     * @return array{route: string, parameters: array<string, scalar>}
     */
    private function landingDefinition(?User $user): array
    {
        foreach ($this->permissions->landingPermissions() as $permission => $definition) {
            if ($this->allows($user, $permission)) {
                return [
                    'route'      => (string) $definition['route'],
                    'parameters' => $definition['parameters'],
                ];
            }
        }

        return [
            'route'      => 'admin.dashboard',
            'parameters' => [],
        ];
    }

    /**
     * Match exact, wildcard, or inherited parent permissions.
     *
     * @param string $permission
     * @param array<int, string> $entries
     *
     * @return bool
     */
    private function matches(string $permission, array $entries): bool
    {
        foreach ($entries as $entry) {
            if ($entry === '*' || $entry === $permission) {
                return true;
            }

            if (str_ends_with($entry, '.*') && str_starts_with($permission, substr($entry, 0, -1))) {
                return true;
            }

            if (str_starts_with($permission, $entry . '.')) {
                return true;
            }

            if ($this->permissions->groupCovers($entry, $permission)) {
                return true;
            }
        }

        return false;
    }
}
