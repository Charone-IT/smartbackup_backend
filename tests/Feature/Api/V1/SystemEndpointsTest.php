<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SystemEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_the_standard_success_envelope(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response
            ->assertOk()
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.service', 'SmartBackup API')
            ->assertJsonPath('data.api_version', 'v1')
            ->assertJsonStructure([
                'data' => ['status', 'service', 'api_version', 'timestamp'],
                'meta' => ['request_id'],
            ]);

        $requestId = $response->json('meta.request_id');

        $this->assertIsString($requestId);
        $this->assertTrue(Str::isUlid($requestId));
        $this->assertSame($requestId, $response->headers->get('X-Request-Id'));
    }

    public function test_capabilities_endpoint_reports_the_locked_limits_and_features(): void
    {
        $response = $this->getJson('/api/v1/capabilities');

        $response
            ->assertOk()
            ->assertJsonPath('data.api_version', 'v1')
            ->assertJsonPath('data.backup.max_file_bytes', 524_288_000)
            ->assertJsonPath('data.ai.enabled', true)
            ->assertJsonPath('data.ai.max_file_bytes', 10_485_760)
            ->assertJsonPath('data.features.authentication', true)
            ->assertJsonPath('data.features.backup_uploads', true)
            ->assertJsonPath('data.features.ai_search', true)
            ->assertJsonFragment(['application/pdf'])
            ->assertJsonFragment(['application/json']);
    }

    public function test_auth_check_rejects_an_unauthenticated_request_with_the_error_envelope(): void
    {
        $response = $this->getJson('/api/v1/auth-check');

        $response
            ->assertUnauthorized()
            ->assertJson([
                'message' => 'Authentication is required.',
                'code' => 'AUTHENTICATION_REQUIRED',
                'errors' => [],
            ])
            ->assertJsonStructure(['request_id']);

        $this->assertSame(
            $response->json('request_id'),
            $response->headers->get('X-Request-Id'),
        );
    }

    public function test_auth_check_accepts_a_sanctum_authenticated_user(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/auth-check')
            ->assertOk()
            ->assertJsonPath('data.authenticated', true);
    }

    public function test_request_id_is_also_added_to_non_api_responses(): void
    {
        $response = $this->get('/');

        $requestId = $response->headers->get('X-Request-Id');

        $this->assertNotNull($requestId);
        $this->assertTrue(Str::isUlid($requestId));
    }
}
