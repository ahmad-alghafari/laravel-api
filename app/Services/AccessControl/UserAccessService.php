<?php

namespace App\Services\AccessControl;

use App\DTOs\AccessControl\ListAccessControlDTO;
use App\DTOs\AccessControl\SyncPermissionsDTO;
use App\DTOs\AccessControl\SyncRolesDTO;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserAccessService
{
    public function __construct(
        private readonly PermissionRegistrar $permissionRegistrar,
    ) {}

    public function paginateUsers(ListAccessControlDTO $dto): LengthAwarePaginator
    {
        return User::query()
            ->with(['roles.permissions', 'permissions'])
            ->when($dto->search !== null, function ($q) use ($dto): void {
                $q->where(function ($sub) use ($dto): void {
                    $sub->where('name', 'like', "%{$dto->search}%")
                        ->orWhere('email', 'like', "%{$dto->search}%")
                        ->orWhere('username', 'like', "%{$dto->search}%");
                });
            })
            ->orderBy('id')
            ->paginate($dto->perPage);
    }

    public function loadAccess(User $user): User
    {
        return $user->loadMissing(['roles.permissions', 'permissions']);
    }

    public function syncRoles(User $user, SyncRolesDTO $dto): User
    {
        $user->syncRoles($dto->roles);
        $this->permissionRegistrar->forgetCachedPermissions();

        return $this->loadAccess($user->fresh());
    }

    public function assignRoles(User $user, SyncRolesDTO $dto): User
    {
        $user->assignRole($dto->roles);
        $this->permissionRegistrar->forgetCachedPermissions();

        return $this->loadAccess($user->fresh());
    }

    public function revokeRole(User $user, Role $role): User
    {
        $user->removeRole($role);
        $this->permissionRegistrar->forgetCachedPermissions();

        return $this->loadAccess($user->fresh());
    }

    public function syncPermissions(User $user, SyncPermissionsDTO $dto): User
    {
        $user->syncPermissions($dto->permissions);
        $this->permissionRegistrar->forgetCachedPermissions();

        return $this->loadAccess($user->fresh());
    }

    public function givePermissions(User $user, SyncPermissionsDTO $dto): User
    {
        $user->givePermissionTo($dto->permissions);
        $this->permissionRegistrar->forgetCachedPermissions();

        return $this->loadAccess($user->fresh());
    }

    public function revokePermission(User $user, Permission $permission): User
    {
        $user->revokePermissionTo($permission);
        $this->permissionRegistrar->forgetCachedPermissions();

        return $this->loadAccess($user->fresh());
    }
}
