<?php

namespace App\DTOs\Auth;

use Illuminate\Http\Request;

readonly class SendPhoneOtpDTO
{
    public function __construct(
        public string $phone,
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            phone: $request->string('phone')->trim()->toString(),
        );
    }
}
