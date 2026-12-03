<?php

namespace App\Http\Controllers\Api\V1;

use App\DTOs\Auth\ChangePasswordDTO;
use App\DTOs\Auth\DeleteAccountDTO;
use App\DTOs\Auth\ForgotPasswordDTO;
use App\DTOs\Auth\LoginDTO;
use App\DTOs\Auth\RegisterDTO;
use App\DTOs\Auth\ResendOtpDTO;
use App\DTOs\Auth\ResetPasswordDTO;
use App\DTOs\Auth\SendPhoneOtpDTO;
use App\DTOs\Auth\VerifyOtpDTO;
use App\DTOs\Auth\VerifyPhoneOtpDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\ChangePasswordRequest;
use App\Http\Requests\Api\V1\Auth\DeleteAccountRequest;
use App\Http\Requests\Api\V1\Auth\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Requests\Api\V1\Auth\ResendOtpRequest;
use App\Http\Requests\Api\V1\Auth\ResetPasswordRequest;
use App\Http\Requests\Api\V1\Auth\SendPhoneOtpRequest;
use App\Http\Requests\Api\V1\Auth\VerifyOtpRequest;
use App\Http\Requests\Api\V1\Auth\VerifyPhoneOtpRequest;
use App\Http\Resources\V1\AuthTokenResource;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register(RegisterDTO::fromRequest($request));

        return (new AuthTokenResource($result))
            ->additional(['message' => 'Registered successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function verifyEmail(Request $request, string $id, string $hash): JsonResponse
    {
        $user = User::findOrFail($id);

        if (! $this->authService->verifyEmailByLink($user, $hash)) {
            return response()->json([
                'message' => 'Invalid email verification link.',
            ], Response::HTTP_FORBIDDEN);
        }

        return response()->json([
            'message' => 'Email verified successfully.',
            'data' => new UserResource($user->fresh()),
        ]);
    }

    public function sendVerificationEmail(Request $request): JsonResponse
    {
        $this->authService->sendEmailVerificationNotification($request->user());

        return response()->json([
            'message' => 'Verification link sent.',
        ]);
    }

    public function sendPhoneOtp(SendPhoneOtpRequest $request): JsonResponse
    {
        $result = $this->authService->sendPhoneOtp(
            $request->user(),
            SendPhoneOtpDTO::fromRequest($request),
        );

        return response()->json([
            'message' => 'OTP sent to phone number.',
            'provider_message_id' => $result->providerMessageId,
        ]);
    }

    public function verifyPhoneOtp(VerifyPhoneOtpRequest $request): UserResource
    {
        $user = $this->authService->verifyPhoneOtp(
            $request->user(),
            VerifyPhoneOtpDTO::fromRequest($request),
        );

        return (new UserResource($user))
            ->additional(['message' => 'Phone number verified and linked successfully.']);
    }

    public function login(LoginRequest $request): AuthTokenResource
    {
        $result = $this->authService->login(LoginDTO::fromRequest($request));

        return (new AuthTokenResource($result))
            ->additional(['message' => 'Logged in successfully.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $this->authService->logoutAll($request->user());

        return response()->json([
            'message' => 'Logged out from all devices successfully.',
        ]);
    }

    public function verifyOtp(VerifyOtpRequest $request): UserResource
    {
        $user = $this->authService->verifyOtp(VerifyOtpDTO::fromRequest($request));

        return (new UserResource($user))
            ->additional(['message' => 'OTP verified successfully.']);
    }

    public function resendOtp(ResendOtpRequest $request): JsonResponse
    {
        $this->authService->resendOtp(ResendOtpDTO::fromRequest($request));

        return response()->json([
            'message' => 'A new OTP code has been sent.',
        ]);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->authService->forgotPassword(ForgotPasswordDTO::fromRequest($request));

        return response()->json([
            'message' => 'If an account exists for that email, a password reset OTP has been sent.',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->authService->resetPassword(ResetPasswordDTO::fromRequest($request));

        return response()->json([
            'message' => 'Password has been reset successfully.',
        ]);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->authService->changePassword(
            $request->user(),
            ChangePasswordDTO::fromRequest($request),
        );

        return response()->json([
            'message' => 'Password changed successfully.',
        ]);
    }

    public function deleteAccount(DeleteAccountRequest $request): JsonResponse
    {
        $this->authService->deleteAccount(
            $request->user(),
            DeleteAccountDTO::fromRequest($request),
        );

        return response()->json([
            'message' => 'Account deleted successfully.',
        ]);
    }
}
