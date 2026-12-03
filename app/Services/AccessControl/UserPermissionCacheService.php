<?php

namespace App\Services\AccessControl;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;

class UserPermissionCacheService
{
    public const SUPER_ADMIN_ROLE = 'super-admin';

    public function __construct(
        private readonly CacheFactory $cacheFactory,
    ) {}

    /**
     * Fetch the user's roles and effective permissions from cache, or load from DB and store for 10 hours.
     *
     * @return array{roles: list<string>, permissions: list<string>}
     */
    public function getAccessSnapshot(User $user): array
    {
        /** @var array{roles: list<string>, permissions: list<string>} $snapshot */
        $snapshot = $this->store()->remember(
            $this->cacheKey($user->getKey()),
            $this->ttl(),
            function () use ($user): array {
                $freshUser = User::query()
                    ->with(['roles.permissions', 'permissions'])
                    ->find($user->getKey());

                if (! $freshUser) {
                    return [
                        'roles' => [],
                        'permissions' => [],
                    ];
                }

                return [
                    'roles' => $freshUser->roles->pluck('name')->values()->all(),
                    'permissions' => $freshUser->getAllPermissions()->pluck('name')->values()->all(),
                ];
            }
        );

        return $snapshot;
    }

    public function hasPermission(User $user, string $permission): bool
    {
        $snapshot = $this->getAccessSnapshot($user);

        if (in_array(self::SUPER_ADMIN_ROLE, $snapshot['roles'], true)) {
            return true;
        }

        return in_array($permission, $snapshot['permissions'], true);
    }

    public function hasRole(User $user, string $role): bool
    {
        $snapshot = $this->getAccessSnapshot($user);

        return in_array($role, $snapshot['roles'], true);
    }

    public function forgetForUser(int|string|User $user): void
    {
        $userId = $user instanceof User ? $user->getKey() : $user;

        if ($userId !== null) {
            $this->store()->forget($this->cacheKey($userId));
        }
    }

    /**
     * @param  iterable<int|string|User>  $users
     */
    public function forgetForUsers(iterable $users): void
    {
        foreach ($users as $user) {
            $this->forgetForUser($user);
        }
    }

    public function cacheKey(int|string $userId): string
    {
        return config('permission.user_cache.prefix', 'user_permissions:').$userId;
    }

    public function ttl(): CarbonInterface
    {
        $hours = max(1, (int) config('permission.user_cache.ttl_hours', 10));

        return now()->addHours($hours);
    }

    private function store(): Repository
    {
        return $this->cacheFactory->store(config('permission.user_cache.store', 'redis'));
    }
}
