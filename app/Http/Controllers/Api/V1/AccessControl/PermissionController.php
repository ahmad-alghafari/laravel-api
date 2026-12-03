<?php

namespace App\Http\Controllers\Api\V1\AccessControl;

use App\DTOs\AccessControl\ListAccessControlDTO;
use App\DTOs\AccessControl\PermissionPayloadDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AccessControl\IndexAccessControlRequest;
use App\Http\Requests\Api\V1\AccessControl\SavePermissionRequest;
use App\Http\Resources\V1\AccessControl\PermissionResource;
use App\Services\AccessControl\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpFoundation\Response;

class PermissionController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissionService,
    ) {}

    public function index(IndexAccessControlRequest $request): AnonymousResourceCollection
    {
        $permissions = $this->permissionService->paginate(ListAccessControlDTO::fromRequest($request));

        return PermissionResource::collection($permissions);
    }

    public function store(SavePermissionRequest $request): JsonResponse
    {
        $permission = $this->permissionService->create(PermissionPayloadDTO::fromRequest($request));

        return (new PermissionResource($permission))
            ->additional(['message' => 'Permission created successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Permission $permission): PermissionResource
    {
        return new PermissionResource($this->permissionService->show($permission));
    }

    public function update(SavePermissionRequest $request, Permission $permission): PermissionResource
    {
        $updated = $this->permissionService->update(
            $permission,
            PermissionPayloadDTO::fromRequest($request, $permission->guard_name),
        );

        return (new PermissionResource($updated))
            ->additional(['message' => 'Permission updated successfully.']);
    }

    public function destroy(Permission $permission): JsonResponse
    {
        $this->permissionService->delete($permission);

        return response()->json([
            'message' => 'Permission deleted successfully.',
        ]);
    }
}
