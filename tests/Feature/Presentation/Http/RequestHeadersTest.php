<?php

declare(strict_types=1);

namespace Tests\Feature\Presentation\Http;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class RequestHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function testEchoesValidRequestId(): void
    {
        $requestId = Str::uuid()->toString();

        $response = $this->getJson('/api/v1/locations', [
            'X-Request-Id' => $requestId,
        ]);

        $response->assertOk()
            ->assertHeader('X-Request-Id', $requestId);
    }

    public function testGeneratesRequestIdWhenHeaderIsMissing(): void
    {
        $response = $this->getJson('/api/v1/locations');

        $response->assertOk();

        $requestId = $response->headers->get('X-Request-Id');

        $this->assertIsString($requestId);
        $this->assertTrue(Str::isUuid($requestId));
    }

    public function testReplacesMalformedRequestId(): void
    {
        $response = $this->getJson('/api/v1/locations', [
            'X-Request-Id' => 'not-a-uuid',
        ]);

        $response->assertOk();

        $requestId = $response->headers->get('X-Request-Id');

        $this->assertIsString($requestId);
        $this->assertTrue(Str::isUuid($requestId));
        $this->assertNotSame('not-a-uuid', $requestId);
    }

    public function testReportsResponseTimeInMilliseconds(): void
    {
        $response = $this->getJson('/api/v1/locations');

        $response->assertOk();

        $duration = $response->headers->get('X-Response-Time-Ms');

        $this->assertIsString($duration);
        $this->assertMatchesRegularExpression('/^\d+$/', $duration);
    }
}
