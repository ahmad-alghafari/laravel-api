<?php

namespace App\DTOs\AccessControl;

use Illuminate\Http\Request;

readonly class SyncPermissionsDTO
{
    /**
     * @param  list<string>  $permissions
     */
    public function __construct(
        public array $permissions,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            permissions: array_values(array_unique(array_map('strval', $request->input('permissions', [])))),
        );
    }
}
