<?php

namespace App\DTOs\AccessControl;

use Illuminate\Http\Request;

readonly class SyncRolesDTO
{
    /**
     * @param  list<string>  $roles
     */
    public function __construct(
        public array $roles,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            roles: array_values(array_unique(array_map('strval', $request->input('roles', [])))),
        );
    }
}
