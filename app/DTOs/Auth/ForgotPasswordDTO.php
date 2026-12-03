<?php

namespace App\DTOs\Auth;

use Illuminate\Http\Request;

readonly class ForgotPasswordDTO
{
    public function __construct(
        public string $email,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            email: $request->string('email')->trim()->lower()->toString(),
        );
    }
}
