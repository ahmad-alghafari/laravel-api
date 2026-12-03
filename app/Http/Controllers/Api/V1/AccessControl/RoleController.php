<?php

namespace App\Http\Controllers\Api\V1\AccessControl;

use App\DTOs\AccessControl\ListAccessControlDTO;
use App\DTOs\AccessControl\RolePayloadDTO;
use App\DTOs\AccessControl\SyncPermissionsDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AccessControl\IndexAccessControlRequest;
use App\Http\Requests\Api\V1\AccessControl\SaveRoleRequest;
use App\Http\Requests\Api\V1\AccessControl\SyncRolePermissionsRequest;
use App\Http\Resources\V1\AccessControl\RoleResource;
use App\Services\AccessControl\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;

class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roleService,
    ) {}

    public function index(IndexAccessControlRequest $request): AnonymousResourceCollection
    {
        $roles = $this->roleService->paginate(ListAccessControlDTO::fromRequest($request));

        return RoleResource::collection($roles);
    }

    public function store(SaveRoleRequest $request): JsonResponse
    {
        $role = $this->roleService->create(RolePayloadDTO::fromRequest($request));

        return (new RoleResource($role))
            ->additional(['message' => 'Role created successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Role $role): RoleResource
    {
        return new RoleResource($this->roleService->show($role));
    }

    public function update(SaveRoleRequest $request, Role $role): RoleResource
    {
        $updated = $this->roleService->update(
            $role,
            RolePayloadDTO::fromRequest($request, $role->guard_name),
        );

        return (new RoleResource($updated))
            ->additional(['message' => 'Role updated successfully.']);
    }

    public function destroy(Role $role): JsonResponse
    {
        $this->roleService->delete($role);

        return response()->json([
            'message' => 'Role deleted successfully.',
        ]);
    }

    public function syncPermissions(SyncRolePermissionsRequest $request, Role $role): RoleResource
    {
        $updated = $this->roleService->syncPermissions(
            $role,
            SyncPermissionsDTO::fromRequest($request),
        );

        return (new RoleResource($updated))
            ->additional(['message' => 'Role permissions synchronized successfully.']);
    }
}
