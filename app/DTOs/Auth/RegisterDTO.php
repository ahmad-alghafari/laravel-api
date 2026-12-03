<?php

namespace App\DTOs\Auth;

use Illuminate\Http\Request;

readonly class RegisterDTO
{
    public function __construct(
        public string $name,
        public ?string $username,
        public string $email,
        public string $password,
        public string $deviceName = 'api',
    ) {}

    public static function fromRequest(Request $request): self
    {
        $username = $request->filled('username')
            ? $request->string('username')->trim()->lower()->toString()
            : null;

        return new self(
            name: $request->string('name')->trim()->toString(),
            username: $username,
            email: $request->string('email')->trim()->lower()->toString(),
            password: $request->string('password')->toString(),
            deviceName: $request->string('device_name', 'api')->trim()->toString() ?: 'api',
        );
    }
}
