<?php

namespace App\DTOs\AccessControl;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Guard;

readonly class PermissionPayloadDTO
{
    public function __construct(
        public string $name,
        public string $guardName,
    ) {}

    public static function fromRequest(Request $request, ?string $defaultGuard = null): self
    {
        $guardName = $request->filled('guard_name')
            ? $request->string('guard_name')->trim()->toString()
            : ($defaultGuard ?? Guard::getDefaultName(User::class));

        return new self(
            name: $request->string('name')->trim()->toString(),
            guardName: $guardName,
        );
    }
}
