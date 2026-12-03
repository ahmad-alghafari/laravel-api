<?php

namespace App\DTOs\Auth;

use App\Models\OtpCode;
use Illuminate\Http\Request;

readonly class VerifyOtpDTO
{
    public function __construct(
        public string $identifier,
        public string $code,
        public string $type = OtpCode::TYPE_EMAIL_VERIFICATION,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $identifier = $request->filled('email')
            ? $request->string('email')->trim()->lower()->toString()
            : $request->string('phone')->trim()->toString();

        $defaultType = $request->filled('phone') && ! $request->filled('email')
            ? OtpCode::TYPE_PHONE_VERIFICATION
            : OtpCode::TYPE_EMAIL_VERIFICATION;

        return new self(
            identifier: $identifier,
            code: $request->string('code')->trim()->toString(),
            type: $request->string('type', $defaultType)->trim()->toString(),
        );
    }
}
