<?php

namespace App\Http\Controllers\Api\V1\AccessControl;

use App\DTOs\AccessControl\ListAccessControlDTO;
use App\DTOs\AccessControl\SyncPermissionsDTO;
use App\DTOs\AccessControl\SyncRolesDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AccessControl\IndexAccessControlRequest;
use App\Http\Requests\Api\V1\AccessControl\SyncUserPermissionsRequest;
use App\Http\Requests\Api\V1\AccessControl\SyncUserRolesRequest;
use App\Http\Resources\V1\AccessControl\UserAccessResource;
use App\Models\User;
use App\Services\AccessControl\UserAccessService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserAccessController extends Controller
{
    public function __construct(
        private readonly UserAccessService $userAccessService,
    ) {}

    public function myAccess(Request $request): UserAccessResource
    {
        return new UserAccessResource($this->userAccessService->loadAccess($request->user()));
    }

    public function index(IndexAccessControlRequest $request): AnonymousResourceCollection
    {
        $users = $this->userAccessService->paginateUsers(ListAccessControlDTO::fromRequest($request));

        return UserAccessResource::collection($users);
    }

    public function show(User $user): UserAccessResource
    {
        return new UserAccessResource($this->userAccessService->loadAccess($user));
    }

    public function syncRoles(SyncUserRolesRequest $request, User $user): UserAccessResource
    {
        $updated = $this->userAccessService->syncRoles($user, SyncRolesDTO::fromRequest($request));

        return (new UserAccessResource($updated))
            ->additional(['message' => 'User roles synchronized successfully.']);
    }

    public function assignRoles(SyncUserRolesRequest $request, User $user): UserAccessResource
    {
        $updated = $this->userAccessService->assignRoles($user, SyncRolesDTO::fromRequest($request));

        return (new UserAccessResource($updated))
            ->additional(['message' => 'Roles assigned to user successfully.']);
    }

    public function revokeRole(User $user, Role $role): UserAccessResource
    {
        $updated = $this->userAccessService->revokeRole($user, $role);

        return (new UserAccessResource($updated))
            ->additional(['message' => 'Role revoked from user successfully.']);
    }

    public function syncPermissions(SyncUserPermissionsRequest $request, User $user): UserAccessResource
    {
        $updated = $this->userAccessService->syncPermissions($user, SyncPermissionsDTO::fromRequest($request));

        return (new UserAccessResource($updated))
            ->additional(['message' => 'User permissions synchronized successfully.']);
    }

    public function givePermissions(SyncUserPermissionsRequest $request, User $user): UserAccessResource
    {
        $updated = $this->userAccessService->givePermissions($user, SyncPermissionsDTO::fromRequest($request));

        return (new UserAccessResource($updated))
            ->additional(['message' => 'Permissions granted to user successfully.']);
    }

    public function revokePermission(User $user, Permission $permission): UserAccessResource
    {
        $updated = $this->userAccessService->revokePermission($user, $permission);

        return (new UserAccessResource($updated))
            ->additional(['message' => 'Permission revoked from user successfully.']);
    }
}
