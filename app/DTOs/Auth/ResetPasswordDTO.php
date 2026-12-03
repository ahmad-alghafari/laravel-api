<?php

namespace App\DTOs\Auth;

use Illuminate\Http\Request;

readonly class ResetPasswordDTO
{
    public function __construct(
        public string $email,
        public string $code,
        public string $password,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            email: $request->string('email')->trim()->lower()->toString(),
            code: $request->string('code')->trim()->toString(),
            password: $request->string('password')->toString(),
        );
    }
}
