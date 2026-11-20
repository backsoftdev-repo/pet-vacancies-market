<?php

declare(strict_types=1);

namespace Tests\Feature\Presentation\Http;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class GetJobsByIdsTest extends TestCase
{
    use CreatesCatalogueData;
    use RefreshDatabase;

    public function testReturnsOnlyRequestedJobs(): void
    {
        $first = $this->createJob();
        $second = $this->createJob();
        $this->createJob();

        $response = $this->json('QUERY', '/api/v1/jobs', [
            'job_ids' => [$first->id, $second->id],
        ]);

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $ids = array_column($response->json('data'), 'id');
        sort($ids);

        $expected = [$first->id, $second->id];
        sort($expected);

        $this->assertSame($expected, $ids);
    }

    public function testReturnsEmptyListForUnknownJobIds(): void
    {
        $response = $this->json('QUERY', '/api/v1/jobs', [
            'job_ids' => [Str::uuid()->toString()],
        ]);

        $response->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function testRejectsDuplicateJobIds(): void
    {
        $job = $this->createJob();

        $response = $this->json('QUERY', '/api/v1/jobs', [
            'job_ids' => [$job->id, $job->id],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['job_ids.0', 'job_ids.1']);
    }
}
