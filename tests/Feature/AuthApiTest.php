<?php

namespace Tests\Feature;

use App\Contracts\OtpServiceInterface;
use App\DTOs\Auth\OtpSendResultDTO;
use App\Models\OtpCode;
use App\Models\User;
use App\Notifications\SendOtpNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_requires_email_and_sends_standard_verification_email(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'No Email',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Ahmad',
            'username' => 'ahmad_dev',
            'email' => 'ahmad@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'device_name' => 'iphone',
        ]);

        $response->assertCreated()
            ->assertHeader('X-API-Version', 'v1')
            ->assertJsonStructure([
                'data' => [
                    'access_token',
                    'token_type',
                    'user' => ['id', 'name', 'username', 'email', 'phone', 'email_verified', 'phone_verified', 'created_at'],
                ],
                'message',
            ])
            ->assertJsonPath('data.user.username', 'ahmad_dev')
            ->assertJsonPath('data.user.email', 'ahmad@example.com')
            ->assertJsonPath('data.user.phone', null)
            ->assertJsonPath('data.user.email_verified', false)
            ->assertJsonPath('data.user.phone_verified', false);

        $user = User::where('email', 'ahmad@example.com')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmail::class);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())],
        );

        $this->getJson($verificationUrl)
            ->assertOk()
            ->assertJsonPath('data.email_verified', true);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_authenticated_user_can_resend_standard_verification_email(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/auth/email/verification-notification')
            ->assertOk();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_authenticated_user_can_add_and_verify_phone_via_otp_service_interface(): void
    {
        $user = User::factory()->create([
            'phone' => null,
            'phone_verified_at' => null,
        ]);
        $token = $user->createToken('web')->plainTextToken;

        $capturedCode = null;

        $this->mock(OtpServiceInterface::class, function (MockInterface $mock) use (&$capturedCode): void {
            $mock->shouldReceive('sendOtp')
                ->once()
                ->withArgs(function (string $phone, string $code, int $expiresInMinutes) use (&$capturedCode): bool {
                    $capturedCode = $code;

                    return $phone === '+962790000001'
                        && strlen($code) === 6
                        && $expiresInMinutes === 10;
                })
                ->andReturn(new OtpSendResultDTO(
                    sent: true,
                    providerMessageId: 'msg_12345',
                ));
        });

        $this->withToken($token)
            ->postJson('/api/v1/auth/phone/send-otp', [
                'phone' => '+962790000001',
            ])
            ->assertOk()
            ->assertJson([
                'message' => 'OTP sent to phone number.',
                'provider_message_id' => 'msg_12345',
            ]);

        $this->assertNull($user->fresh()->phone);

        $this->withToken($token)
            ->postJson('/api/v1/auth/phone/verify-otp', [
                'phone' => '+962790000001',
                'code' => '000000',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        $this->withToken($token)
            ->postJson('/api/v1/auth/phone/verify-otp', [
                'phone' => '+962790000001',
                'code' => $capturedCode,
            ])
            ->assertOk()
            ->assertJsonPath('data.phone', '+962790000001')
            ->assertJsonPath('data.phone_verified', true);

        $this->assertSame('+962790000001', $user->fresh()->phone);
        $this->assertNotNull($user->fresh()->phone_verified_at);
    }

    public function test_phone_otp_send_failure_from_external_provider_returns_validation_error(): void
    {
        $user = User::factory()->create(['phone' => null, 'phone_verified_at' => null]);
        $token = $user->createToken('web')->plainTextToken;

        $this->mock(OtpServiceInterface::class, function (MockInterface $mock): void {
            $mock->shouldReceive('sendOtp')
                ->once()
                ->andReturn(new OtpSendResultDTO(
                    sent: false,
                    errorMessage: 'Provider gateway unavailable.',
                ));
        });

        $this->withToken($token)
            ->postJson('/api/v1/auth/phone/send-otp', [
                'phone' => '+962790000002',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_user_can_login_with_email_username_or_phone(): void
    {
        $user = User::factory()->create([
            'username' => 'ahmad_user',
            'email' => 'ahmad_login@example.com',
            'phone' => '+962791112233',
            'password' => 'Secret123!',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'login' => 'ahmad_login@example.com',
            'password' => 'WrongPassword',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['login']);

        foreach (['ahmad_login@example.com', 'ahmad_user', '+962791112233'] as $identifier) {
            $loginResponse = $this->postJson('/api/v1/auth/login', [
                'login' => $identifier,
                'password' => 'Secret123!',
            ])->assertOk();

            $token = $loginResponse->json('data.access_token');
            $this->assertNotEmpty($token);

            $this->withToken($token)
                ->getJson('/api/v1/auth/me')
                ->assertOk()
                ->assertJsonPath('data.id', $user->id);

            $this->withToken($token)
                ->postJson('/api/v1/auth/logout')
                ->assertOk();

            Auth::forgetGuards();
        }

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_user_can_logout_from_all_devices(): void
    {
        $user = User::factory()->create();
        $token1 = $user->createToken('web')->plainTextToken;
        $user->createToken('mobile');

        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->withToken($token1)
            ->postJson('/api/v1/auth/logout-all')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_user_can_request_forgot_password_and_reset_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'password' => 'OldPassword123!',
        ]);
        $user->createToken('web');

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $user->email,
        ])->assertOk();

        $resetCode = null;
        Notification::assertSentTo($user, SendOtpNotification::class, function (SendOtpNotification $n) use (&$resetCode) {
            $resetCode = $n->code;

            return $n->type === OtpCode::TYPE_PASSWORD_RESET;
        });

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'code' => $resetCode,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_authenticated_user_can_change_password(): void
    {
        $user = User::factory()->create([
            'password' => 'OldPassword123!',
        ]);
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/v1/auth/change-password', [
                'current_password' => 'WrongCurrent',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        $this->withToken($token)
            ->putJson('/api/v1/auth/change-password', [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])->assertOk();

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }

    public function test_authenticated_user_can_delete_account(): void
    {
        $user = User::factory()->create([
            'password' => 'Secret123!',
        ]);
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)
            ->deleteJson('/api/v1/auth/delete-account', [
                'password' => 'WrongPassword',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->withToken($token)
            ->deleteJson('/api/v1/auth/delete-account', [
                'password' => 'Secret123!',
            ])->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
