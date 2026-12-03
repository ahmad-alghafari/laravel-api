<?php

namespace App\Services\AccessControl;

use App\DTOs\AccessControl\ListAccessControlDTO;
use App\DTOs\AccessControl\RolePayloadDTO;
use App\DTOs\AccessControl\SyncPermissionsDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleService
{
    public const PROTECTED_ROLE = 'super-admin';

    public function __construct(
        private readonly PermissionRegistrar $permissionRegistrar,
    ) {}

    public function paginate(ListAccessControlDTO $dto): LengthAwarePaginator
    {
        $rolesTable = config('permission.table_names.roles', 'roles');
        $modelHasRolesTable = config('permission.table_names.model_has_roles', 'model_has_roles');
        $rolePivotKey = config('permission.column_names.role_pivot_key') ?: 'role_id';

        return Role::query()
            ->select("{$rolesTable}.*")
            ->with('permissions')
            ->withCount('permissions')
            ->selectSub(
                DB::table($modelHasRolesTable)
                    ->selectRaw('COUNT(*)')
                    ->whereColumn("{$modelHasRolesTable}.{$rolePivotKey}", "{$rolesTable}.id"),
                'users_count'
            )
            ->when($dto->search !== null, fn ($q) => $q->where('name', 'like', "%{$dto->search}%"))
            ->when($dto->guardName !== null, fn ($q) => $q->where('guard_name', $dto->guardName))
            ->orderBy('name')
            ->paginate($dto->perPage);
    }

    public function show(Role $role): Role
    {
        $modelHasRolesTable = config('permission.table_names.model_has_roles', 'model_has_roles');
        $rolePivotKey = config('permission.column_names.role_pivot_key') ?: 'role_id';

        $role->loadMissing('permissions')->loadCount('permissions');
        $role->setAttribute(
            'users_count',
            DB::table($modelHasRolesTable)->where($rolePivotKey, $role->id)->count(),
        );

        return $role;
    }

    public function create(RolePayloadDTO $dto): Role
    {
        $role = DB::transaction(function () use ($dto): Role {
            /** @var Role $role */
            $role = Role::create([
                'name' => $dto->name,
                'guard_name' => $dto->guardName,
            ]);

            if ($dto->permissions !== null) {
                $role->syncPermissions($dto->permissions);
            }

            return $role;
        });

        $this->permissionRegistrar->forgetCachedPermissions();

        return $this->show($role);
    }

    public function update(Role $role, RolePayloadDTO $dto): Role
    {
        if ($role->name === self::PROTECTED_ROLE && $dto->name !== self::PROTECTED_ROLE) {
            throw ValidationException::withMessages([
                'name' => ['The super-admin role cannot be renamed.'],
            ]);
        }

        DB::transaction(function () use ($role, $dto): void {
            $role->update([
                'name' => $dto->name,
                'guard_name' => $dto->guardName,
            ]);

            if ($dto->permissions !== null) {
                $role->syncPermissions($dto->permissions);
            }
        });

        $this->permissionRegistrar->forgetCachedPermissions();

        return $this->show($role->fresh());
    }

    public function delete(Role $role): void
    {
        if ($role->name === self::PROTECTED_ROLE) {
            throw ValidationException::withMessages([
                'role' => ['The super-admin role cannot be deleted.'],
            ]);
        }

        $role->delete();
        $this->permissionRegistrar->forgetCachedPermissions();
    }

    public function syncPermissions(Role $role, SyncPermissionsDTO $dto): Role
    {
        $role->syncPermissions($dto->permissions);
        $this->permissionRegistrar->forgetCachedPermissions();

        return $this->show($role->fresh());
    }
}
