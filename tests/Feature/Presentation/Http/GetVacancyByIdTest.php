<?php

declare(strict_types=1);

namespace Tests\Feature\Presentation\Http;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class GetVacancyByIdTest extends TestCase
{
    use CreatesCatalogueData;
    use RefreshDatabase;

    public function testReturnsDetailWithRequirementsInterviewersAndSources(): void
    {
        $employer = $this->createEmployer();
        $vacancy = $this->createVacancy($employer, 'Senior PHP engineer');
        $this->assignRequirement($vacancy, $this->createRequirement('PHP'));
        $this->assignRequirement($vacancy, $this->createRequirement('DDD'));
        $this->createInterviewer($employer, 'Zoe Doe');
        $this->createInterviewer($employer, 'Adam Smith');
        $this->createInterviewer($employer, 'Removed Person', '2025-01-01 00:00:00');
        $portal = $this->createPortal();
        $this->createSource($vacancy, $portal, 'New posting', new DateTimeImmutable('2025-06-01'), 'New text');
        $this->createSource($vacancy, $portal, 'Old posting', new DateTimeImmutable('2025-01-01'), 'Old text');

        $response = $this->getJson('/api/v1/vacancy/' . $vacancy->id);

        $response->assertOk()
            ->assertJsonPath('data.id', $vacancy->id)
            ->assertJsonPath('data.title', 'Senior PHP engineer')
            ->assertJsonCount(2, 'data.requirements')
            ->assertJsonPath('data.requirements.0.title', 'DDD')
            ->assertJsonPath('data.requirements.1.title', 'PHP')
            ->assertJsonCount(2, 'data.interviewers')
            ->assertJsonPath('data.interviewers.0.full_name', 'Adam Smith')
            ->assertJsonPath('data.interviewers.1.full_name', 'Zoe Doe')
            ->assertJsonCount(2, 'data.vacancy_sources')
            ->assertJsonPath('data.vacancy_sources.0.title', 'Old posting')
            ->assertJsonPath('data.vacancy_sources.0.contents.0.value', 'Old text')
            ->assertJsonPath('data.vacancy_sources.1.title', 'New posting');
    }

    public function testReturnsNotFoundForUnknownVacancy(): void
    {
        $response = $this->getJson('/api/v1/vacancy/' . Str::uuid()->toString());

        $response->assertNotFound();
    }

    public function testRejectsMalformedVacancyId(): void
    {
        $response = $this->getJson('/api/v1/vacancy/not-a-uuid');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['id']);
    }
}
