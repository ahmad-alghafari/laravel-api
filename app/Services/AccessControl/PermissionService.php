<?php

namespace App\Services\AccessControl;

use App\DTOs\AccessControl\ListAccessControlDTO;
use App\DTOs\AccessControl\PermissionPayloadDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionService
{
    public function __construct(
        private readonly PermissionRegistrar $permissionRegistrar,
    ) {}

    public function paginate(ListAccessControlDTO $dto): LengthAwarePaginator
    {
        return Permission::query()
            ->withCount('roles')
            ->when($dto->search !== null, fn ($q) => $q->where('name', 'like', "%{$dto->search}%"))
            ->when($dto->guardName !== null, fn ($q) => $q->where('guard_name', $dto->guardName))
            ->orderBy('name')
            ->paginate($dto->perPage);
    }

    public function show(Permission $permission): Permission
    {
        return $permission->loadMissing('roles')->loadCount('roles');
    }

    public function create(PermissionPayloadDTO $dto): Permission
    {
        /** @var Permission $permission */
        $permission = Permission::create([
            'name' => $dto->name,
            'guard_name' => $dto->guardName,
        ]);

        $this->permissionRegistrar->forgetCachedPermissions();

        return $this->show($permission);
    }

    public function update(Permission $permission, PermissionPayloadDTO $dto): Permission
    {
        $permission->update([
            'name' => $dto->name,
            'guard_name' => $dto->guardName,
        ]);

        $this->permissionRegistrar->forgetCachedPermissions();

        return $this->show($permission->fresh());
    }

    public function delete(Permission $permission): void
    {
        $permission->delete();
        $this->permissionRegistrar->forgetCachedPermissions();
    }
}
