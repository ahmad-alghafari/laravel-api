<?php

namespace App\Services;

use App\Contracts\OtpServiceInterface;
use App\DTOs\Auth\ChangePasswordDTO;
use App\DTOs\Auth\DeleteAccountDTO;
use App\DTOs\Auth\ForgotPasswordDTO;
use App\DTOs\Auth\LoginDTO;
use App\DTOs\Auth\OtpSendResultDTO;
use App\DTOs\Auth\RegisterDTO;
use App\DTOs\Auth\ResendOtpDTO;
use App\DTOs\Auth\ResetPasswordDTO;
use App\DTOs\Auth\SendPhoneOtpDTO;
use App\DTOs\Auth\VerifyOtpDTO;
use App\DTOs\Auth\VerifyPhoneOtpDTO;
use App\Models\OtpCode;
use App\Models\User;
use App\Notifications\SendOtpNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use RuntimeException;

class AuthService
{
    private const OTP_EXPIRY_MINUTES = 10;

    public function __construct(
        private readonly ?OtpServiceInterface $otpService = null,
    ) {}

    /**
     * Register a new user with a required email, fire standard email verification, and issue a token.
     *
     * @return array{user: User, token: string}
     */
    public function register(RegisterDTO $dto): array
    {
        $user = User::create([
            'name' => $dto->name,
            'username' => $dto->username,
            'email' => $dto->email,
            'password' => $dto->password,
        ]);

        event(new Registered($user));

        $token = $user->createToken($dto->deviceName)->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Authenticate a user using email, username, or phone number and issue a Sanctum token.
     *
     * @return array{user: User, token: string}
     */
    public function login(LoginDTO $dto): array
    {
        $login = trim($dto->login);

        $user = filter_var($login, FILTER_VALIDATE_EMAIL)
            ? User::where('email', strtolower($login))->first()
            : User::where('username', strtolower($login))
                ->orWhere('phone', $login)
                ->first();

        if (! $user || ! Hash::check($dto->password, $user->password)) {
            throw ValidationException::withMessages([
                'login' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $user->createToken($dto->deviceName)->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Verify a user's email using the standard signed verification link hash.
     */
    public function verifyEmailByLink(User $user, string $hash): bool
    {
        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return false;
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return true;
    }

    /**
     * Resend the standard Laravel email verification notification.
     */
    public function sendEmailVerificationNotification(User $user): void
    {
        if ($user->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'email' => ['Email is already verified.'],
            ]);
        }

        $user->sendEmailVerificationNotification();
    }

    /**
     * Generate a 6-digit OTP and send it to the user's phone via the bound OtpServiceInterface.
     */
    public function sendPhoneOtp(User $user, SendPhoneOtpDTO $dto): OtpSendResultDTO
    {
        if ($this->otpService === null) {
            throw new RuntimeException('No OtpServiceInterface implementation is bound.');
        }

        if ($user->phone === $dto->phone && $user->phone_verified_at !== null) {
            throw ValidationException::withMessages([
                'phone' => ['This phone number is already verified on your account.'],
            ]);
        }

        $plainCode = $this->createOtpRecord($dto->phone, OtpCode::TYPE_PHONE_VERIFICATION);

        $result = $this->otpService->sendOtp($dto->phone, $plainCode, self::OTP_EXPIRY_MINUTES);

        if (! $result->sent) {
            throw ValidationException::withMessages([
                'phone' => [$result->errorMessage ?? 'Unable to send OTP to the provided phone number.'],
            ]);
        }

        return $result;
    }

    /**
     * Verify the phone OTP and attach the verified phone number to the user.
     */
    public function verifyPhoneOtp(User $user, VerifyPhoneOtpDTO $dto): User
    {
        DB::transaction(function () use ($user, $dto): void {
            $this->consumeOtp($dto->phone, $dto->code, OtpCode::TYPE_PHONE_VERIFICATION);

            $user->forceFill([
                'phone' => $dto->phone,
                'phone_verified_at' => now(),
            ])->save();
        });

        return $user->fresh();
    }

    /**
     * Revoke the current access token for the authenticated user.
     */
    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }

    /**
     * Revoke all access tokens for the authenticated user.
     */
    public function logoutAll(User $user): void
    {
        $user->tokens()->delete();
    }

    /**
     * Verify an email/password-reset OTP code.
     */
    public function verifyOtp(VerifyOtpDTO $dto): User
    {
        $user = $this->findUserByIdentifier($dto->identifier);

        DB::transaction(function () use ($dto, $user): void {
            $this->consumeOtp($dto->identifier, $dto->code, $dto->type);

            if ($dto->type === OtpCode::TYPE_EMAIL_VERIFICATION && $user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
        });

        return $user->fresh();
    }

    /**
     * Invalidate previous unused OTPs and send a fresh email OTP code.
     */
    public function resendOtp(ResendOtpDTO $dto): void
    {
        $user = $this->findUserByIdentifier($dto->identifier);

        if ($dto->type === OtpCode::TYPE_EMAIL_VERIFICATION && $user->email_verified_at !== null) {
            throw ValidationException::withMessages([
                'email' => ['Email is already verified.'],
            ]);
        }

        $this->issueEmailOtp($user, $dto->identifier, $dto->type);
    }

    /**
     * Send a password reset OTP if the user exists.
     */
    public function forgotPassword(ForgotPasswordDTO $dto): void
    {
        $user = User::where('email', $dto->email)->first();

        if ($user) {
            $this->issueEmailOtp($user, $dto->email, OtpCode::TYPE_PASSWORD_RESET);
        }
    }

    /**
     * Reset the user's password using a valid password reset OTP and revoke all tokens.
     */
    public function resetPassword(ResetPasswordDTO $dto): void
    {
        $user = User::where('email', $dto->email)->firstOrFail();

        DB::transaction(function () use ($dto, $user): void {
            $this->consumeOtp($dto->email, $dto->code, OtpCode::TYPE_PASSWORD_RESET);

            $user->forceFill(['password' => $dto->password])->save();
            $user->tokens()->delete();
        });
    }

    /**
     * Change the authenticated user's password after verifying the current password.
     */
    public function changePassword(User $user, ChangePasswordDTO $dto): void
    {
        if (! Hash::check($dto->currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->forceFill(['password' => $dto->newPassword])->save();
    }

    /**
     * Verify password, revoke all tokens and OTPs, and delete the user account.
     */
    public function deleteAccount(User $user, DeleteAccountDTO $dto): void
    {
        if (! Hash::check($dto->password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['The provided password is incorrect.'],
            ]);
        }

        DB::transaction(function () use ($user): void {
            $identifiers = array_values(array_filter([$user->email, $user->phone]));
            if ($identifiers !== []) {
                OtpCode::whereIn('email', $identifiers)->delete();
            }

            $user->tokens()->delete();
            $user->delete();
        });
    }

    private function findUserByIdentifier(string $identifier): User
    {
        return User::where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->firstOrFail();
    }

    private function createOtpRecord(string $identifier, string $type): string
    {
        OtpCode::where('email', $identifier)
            ->where('type', $type)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        OtpCode::create([
            'email' => $identifier,
            'code' => Hash::make($plainCode),
            'type' => $type,
            'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
        ]);

        return $plainCode;
    }

    private function issueEmailOtp(User $user, string $identifier, string $type): void
    {
        $plainCode = $this->createOtpRecord($identifier, $type);

        $user->notify(new SendOtpNotification($plainCode, $type, self::OTP_EXPIRY_MINUTES));
    }

    private function consumeOtp(string $identifier, string $plainCode, string $type): void
    {
        $otp = OtpCode::where('email', $identifier)
            ->where('type', $type)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $otp || $otp->isExpired() || ! Hash::check($plainCode, $otp->code)) {
            throw ValidationException::withMessages([
                'code' => ['The OTP code is invalid or has expired.'],
            ]);
        }

        $otp->forceFill(['used_at' => now()])->save();
    }
}
