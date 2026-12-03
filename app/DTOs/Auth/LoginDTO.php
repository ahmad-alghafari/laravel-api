<?php

namespace App\DTOs\Auth;

use Illuminate\Http\Request;

readonly class LoginDTO
{
    public function __construct(
        public string $login,
        public string $password,
        public string $deviceName = 'api',
    ) {}

    public static function fromRequest(Request $request): self
    {
        return new self(
            login: $request->string('login')->trim()->toString(),
            password: $request->string('password')->toString(),
            deviceName: $request->string('device_name', 'api')->trim()->toString() ?: 'api',
        );
    }
}
