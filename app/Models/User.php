<?php

declare(strict_types=1);

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\HigherOrderCollectionProxy;
use JobMetric\Metadata\HasMeta;
use JobMetric\Rolix\Traits\HasRole;
use Laravel\Sanctum\HasApiTokens;
use Throwable;
use Tymon\JWTAuth\Contracts\JWTSubject;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

/**
 * Represent an authenticated application user.
 *
 * @property mixed $id
 * @property HigherOrderCollectionProxy|mixed $name
 * @property HigherOrderCollectionProxy|mixed $email
 * @property HigherOrderCollectionProxy|mixed|null $email_verified_at
 * @property int|null $avatar_preset
 * @property HigherOrderCollectionProxy|mixed $two_factor_enabled_at
 * @property HigherOrderCollectionProxy|mixed $two_factor_pending_at
 * @property HigherOrderCollectionProxy|mixed $two_factor_pending_secret
 * @property mixed $two_factor_secret
 * @property bool $status
 */
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasMeta, HasRole, Notifiable;

    /**
     * Restrict account metadata to profile attributes owned by this model.
     *
     * @var list<string>
     */
    private array $metadata = ['first_name', 'last_name', 'gender'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'status',
        'avatar_preset',
    ];

    /**
     * Describe the membership and role grants that participate in CMS access decisions.
     *
     * @return list<array{name: string|null, kind: string, allow: array, deny: array}>
     */
    public function adminPermissionSources(): array
    {
        if ($this->hasSuperMembership()) {
            return $this->memberships()->where(fn ($query) => $query->whereNull('expired_at')->orWhere('expired_at', '>', now()))
                ->whereHas('role', fn ($query) => $query->where('is_super', true))->with('role')->get()
                ->map(fn ($membership) => ['name' => $membership->role->name, 'kind' => 'super', 'allow' => ['*'], 'deny' => []])->all();
        }

        $memberships = $this->validMemberships();
        $roles = $this->extractRolesFromMemberships($memberships)->unique('id');
        $memberships->loadMissing('role');

        return $memberships->map(fn ($membership) => [
            'name' => $membership->role?->name, 'kind' => 'membership',
            'allow' => $membership->allow ?? [], 'deny' => $membership->deny ?? [],
        ])->concat($roles->map(fn ($role) => [
            'name' => $role->name, 'kind' => 'role', 'allow' => $role->allow ?? [], 'deny' => $role->deny ?? [],
        ]))->values()->all();
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_pending_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at'         => 'datetime',
            'password'                  => 'hashed',
            'status'                    => 'boolean',
            'avatar_preset'             => 'integer',
            'ui_preferences'            => 'array',
            'two_factor_secret'         => 'encrypted',
            'two_factor_pending_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_enabled_at'     => 'datetime',
            'two_factor_pending_at'     => 'datetime',
            'two_factor_last_step'      => 'integer',
        ];
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }

    /**
     * Send the password reset notification to the user.
     *
     * @param string $token
     *
     * @return void
     */
    public function sendPasswordResetNotification($token): void
    {
        $locale = \App\Support\LocaleCatalog::resolve($this->ui_preferences['locale'] ?? app()->getLocale());
        $history = app(\App\Services\Users\EmailHistory::class);
        $notification = new ResetPasswordNotification($token);
        $notification->deliveryId = $history->start($this->email, 'reset', $this->id);
        try {
            $this->notify($notification->locale($locale));
        } catch (\Throwable $exception) {
            $history->finish($notification->deliveryId, 'failed');

            throw $exception;
        }
    }

    /**
     * Get the selected avatar URL for the configured provider.
     *
     * @return string|null
     */
    public function avatarUrl(): ?string
    {
        if ($this->avatar_preset === -1) {
            return $this->gravatarUrl();
        }

        if ($this->avatar_preset === null || $this->avatar_preset < 1 || $this->avatar_preset > 45) {
            return null;
        }

        return asset(sprintf('vuero/images/admin/avatars/presets/avatar-%02d.webp', $this->avatar_preset));
    }

    /**
     * Build the Gravatar URL for the account email address.
     *
     * @param bool $requireImage
     *
     * @return string
     */
    public function gravatarUrl(bool $requireImage = false): string
    {
        $hash = md5(strtolower(trim((string) $this->email)));
        $fallback = $requireImage ? '404' : 'mp';

        return "https://www.gravatar.com/avatar/{$hash}?s=256&d={$fallback}&r=g";
    }

    /**
     * Build the full name from metadata and update the users table when needed.
     *
     * @return void
     * @throws Throwable
     */
    public function synchronizeFullName(): void
    {
        $fullName = trim((string) $this->getMetadata('first_name', '') . ' ' . (string) $this->getMetadata('last_name', ''));
        if ($fullName === '' || $fullName === $this->getAttribute('name')) {
            return;
        }

        $this->forceFill([
            'name' => $fullName,
        ]);

        static::query()->whereKey($this->getKey())->update([
            'name' => $fullName,
        ]);
    }
}
