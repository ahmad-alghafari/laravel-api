<?php

namespace App\DTOs\Auth;

use Illuminate\Http\Request;

readonly class VerifyPhoneOtpDTO
{
    public function __construct(
        public string $phone,
        public string $code,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            phone: $request->string('phone')->trim()->toString(),
            code: $request->string('code')->trim()->toString(),
        );
    }
}
