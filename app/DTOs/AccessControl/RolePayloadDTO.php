<?php

namespace App\DTOs\AccessControl;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Guard;

readonly class RolePayloadDTO
{
    /**
     * @param  list<string>|null  $permissions
     */
    public function __construct(
        public string $name,
        public string $guardName,
        public ?array $permissions = null,
    ) {}

    public static function fromRequest(Request $request, ?string $defaultGuard = null): self
    {
        $guardName = $request->filled('guard_name')
            ? $request->string('guard_name')->trim()->toString()
            : ($defaultGuard ?? Guard::getDefaultName(User::class));

        $permissions = $request->has('permissions')
            ? array_values(array_unique(array_map('strval', $request->input('permissions', []))))
            : null;

        return new self(
            name: $request->string('name')->trim()->toString(),
            guardName: $guardName,
            permissions: $permissions,
        );
    }
}
