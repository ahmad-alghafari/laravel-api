<?php

namespace App\DTOs\AccessControl;

use Illuminate\Http\Request;

readonly class ListAccessControlDTO
{
    public function __construct(
        public ?string $search = null,
        public ?string $guardName = null,
        public int $perPage = 15,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $search = $request->filled('search')
            ? $request->string('search')->trim()->toString()
            : null;

        $guardName = $request->filled('guard_name')
            ? $request->string('guard_name')->trim()->toString()
            : null;

        $perPage = max(1, min(100, $request->integer('per_page', 15)));

        return new self(
            search: $search,
            guardName: $guardName,
            perPage: $perPage,
        );
    }
}
