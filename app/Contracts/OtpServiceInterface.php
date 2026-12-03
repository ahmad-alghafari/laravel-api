<?php

namespace App\Contracts;

use App\DTOs\Auth\OtpSendResultDTO;

interface OtpServiceInterface
{
    /**
     * Send an OTP code to the given phone number via the external SMS/OTP provider.
     */
    public function sendOtp(string $phone, string $code, int $expiresInMinutes): OtpSendResultDTO;
}
