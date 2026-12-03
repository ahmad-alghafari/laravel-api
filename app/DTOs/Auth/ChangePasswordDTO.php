<?php

namespace App\DTOs\Auth;

use Illuminate\Http\Request;

readonly class ChangePasswordDTO
{
    public function __construct(
        public string $currentPassword,
        public string $newPassword,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            currentPassword: $request->string('current_password')->toString(),
            newPassword: $request->string('password')->toString(),
        );
    }
}
