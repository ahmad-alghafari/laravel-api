<?php

namespace App\DTOs\Auth;

readonly class OtpSendResultDTO
{
    public function __construct(
        public bool $sent,
        public ?string $providerMessageId = null,
        public ?string $errorMessage = null,
    ) {}
}
