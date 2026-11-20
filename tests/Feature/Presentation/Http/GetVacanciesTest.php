<?php

declare(strict_types=1);

namespace Tests\Feature\Presentation\Http;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GetVacanciesTest extends TestCase
{
    use CreatesCatalogueData;
    use RefreshDatabase;

    public function testReturnsPaginatedEnvelopeForVacanciesOfTheRequestedJob(): void
    {
        $employer = $this->createEmployer();
        $job = $this->createJob();
        $vacancy = $this->createVacancy($employer, 'Backend engineer', [
            'min_salary' => 3000,
            'max_salary' => 5000,
        ]);
        $otherJob = $this->createJob();
        $this->assignToJob($vacancy, $job);
        $this->assignToJob($this->createVacancy($employer, 'Not for this job'), $otherJob);

        $response = $this->json('QUERY', '/api/v1/vacancies', [
            'job_id' => $job->id,
            'per_page' => 10,
        ]);

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.last_page', 1)
            ->assertJsonPath('data.0.id', $vacancy->id)
            ->assertJsonPath('data.0.title', 'Backend engineer')
            ->assertJsonPath('data.0.employer.employer_id', $employer->id)
            ->assertJsonPath('data.0.employer.employer_title', $employer->title)
            ->assertJsonPath('data.0.min_salary', 3000)
            ->assertJsonPath('data.0.max_salary', 5000);
    }

    public function testFiltersByEmploymentTypeOverlap(): void
    {
        $employer = $this->createEmployer();
        $job = $this->createJob();
        $partTime = $this->createVacancy($employer, 'Part time', [
            'employment_types' => ['part-time', 'contract'],
        ]);
        $fullTime = $this->createVacancy($employer, 'Full time', [
            'employment_types' => ['full-time'],
        ]);
        $this->assignToJob($partTime, $job);
        $this->assignToJob($fullTime, $job);

        $response = $this->json('QUERY', '/api/v1/vacancies', [
            'job_id' => $job->id,
            'employment_types' => ['part-time'],
        ]);

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $partTime->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function testRejectsMissingJobId(): void
    {
        $response = $this->json('QUERY', '/api/v1/vacancies', ['per_page' => 10]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['job_id']);
    }

    public function testRejectsUnknownStatusValue(): void
    {
        $job = $this->createJob();

        $response = $this->json('QUERY', '/api/v1/vacancies', [
            'job_id' => $job->id,
            'status' => 'archived',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function testRejectsPerPageAboveTheLimit(): void
    {
        $job = $this->createJob();

        $response = $this->json('QUERY', '/api/v1/vacancies', [
            'job_id' => $job->id,
            'per_page' => 101,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['per_page']);
    }
}
