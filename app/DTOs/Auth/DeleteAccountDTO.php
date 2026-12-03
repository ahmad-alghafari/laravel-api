<?php

namespace App\DTOs\Auth;

use Illuminate\Http\Request;

readonly class DeleteAccountDTO
{
    public function __construct(
        public string $password,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            password: $request->string('password')->toString(),
        );
    }
}
