<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiVersioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_url_path_versioning_returns_v1_response_and_header(): void
    {
        $response = $this->getJson('/api/v1/status');

        $response->assertOk()
            ->assertHeader('X-API-Version', 'v1')
            ->assertJson([
                'status' => 'ok',
                'version' => 'v1',
            ]);
    }

    public function test_header_versioning_with_x_api_version_works_on_unversioned_route(): void
    {
        $response = $this->getJson('/api/status', [
            'X-API-Version' => 'v1',
        ]);

        $response->assertOk()
            ->assertHeader('X-API-Version', 'v1')
            ->assertJson([
                'status' => 'ok',
                'version' => 'v1',
            ]);
    }

    public function test_numeric_header_version_is_normalized(): void
    {
        $response = $this->getJson('/api/status', [
            'X-API-Version' => '1',
        ]);

        $response->assertOk()
            ->assertHeader('X-API-Version', 'v1')
            ->assertJson([
                'version' => 'v1',
            ]);
    }

    public function test_accept_version_header_is_supported(): void
    {
        $response = $this->getJson('/api/status', [
            'Accept-Version' => 'v1',
        ]);

        $response->assertOk()
            ->assertHeader('X-API-Version', 'v1')
            ->assertJson([
                'version' => 'v1',
            ]);
    }

    public function test_unversioned_route_defaults_to_configured_default_version(): void
    {
        $response = $this->getJson('/api/status');

        $response->assertOk()
            ->assertHeader('X-API-Version', 'v1')
            ->assertJson([
                'version' => 'v1',
            ]);
    }

    public function test_unsupported_api_version_header_returns_bad_request(): void
    {
        $response = $this->getJson('/api/status', [
            'X-API-Version' => 'v99',
        ]);

        $response->assertBadRequest()
            ->assertJson([
                'message' => 'Unsupported API version.',
                'requested_version' => 'v99',
                'supported_versions' => ['v1'],
            ]);
    }

    public function test_mismatched_url_and_header_versions_return_bad_request(): void
    {
        $response = $this->getJson('/api/v1/status', [
            'X-API-Version' => 'v2',
        ]);

        $response->assertBadRequest()
            ->assertJson([
                'message' => 'API version mismatch between URL and header.',
                'url_version' => 'v1',
                'header_version' => 'v2',
            ]);
    }

    public function test_deprecated_version_attaches_deprecation_and_sunset_headers(): void
    {
        config()->set('api.deprecated_versions', [
            'v1' => '2027-01-01',
        ]);

        $response = $this->getJson('/api/v1/status');

        $response->assertOk()
            ->assertHeader('X-API-Version', 'v1')
            ->assertHeader('Deprecation', 'true')
            ->assertHeader('Sunset', '2027-01-01');
    }

    public function test_authenticated_versioned_user_endpoint_returns_user_and_version_header(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/user');

        $response->assertOk()
            ->assertHeader('X-API-Version', 'v1')
            ->assertJsonPath('data.id', $user->id);
    }
}
