<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ApiErrorEnvelopeTest extends TestCase
{
    public function test_unknown_api_route_uses_the_standard_not_found_error(): void
    {
        $this->getJson('/api/v1/not-a-real-endpoint')
            ->assertNotFound()
            ->assertJson([
                'message' => 'The requested resource was not found.',
                'code' => 'RESOURCE_NOT_FOUND',
                'errors' => [],
            ])
            ->assertJsonStructure(['request_id']);
    }

    public function test_validation_exception_uses_the_standard_error_envelope(): void
    {
        Route::post('/api/v1/test-validation', function () {
            request()->validate([
                'name' => ['required', 'string'],
            ]);
        });

        $this->postJson('/api/v1/test-validation')
            ->assertUnprocessable()
            ->assertJson([
                'message' => 'The given data was invalid.',
                'code' => 'VALIDATION_FAILED',
            ])
            ->assertJsonValidationErrors(['name'])
            ->assertJsonStructure(['request_id']);
    }

    public function test_unexpected_exception_is_sanitized(): void
    {
        Route::get('/api/v1/test-error', function () {
            throw new RuntimeException('Sensitive implementation detail');
        });

        $response = $this->getJson('/api/v1/test-error');

        $response
            ->assertInternalServerError()
            ->assertJson([
                'message' => 'An unexpected error occurred.',
                'code' => 'INTERNAL_ERROR',
                'errors' => [],
            ])
            ->assertJsonMissing(['Sensitive implementation detail']);

        $this->assertStringNotContainsString(
            'Sensitive implementation detail',
            $response->getContent(),
        );
    }
}
