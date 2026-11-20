<?php

declare(strict_types=1);

namespace Tests\Feature\Presentation\Http;

use App\Infrastructure\Eloquents\Models\ContentModel;
use App\Infrastructure\Eloquents\Models\EmployerModel;
use App\Infrastructure\Eloquents\Models\InterviewerModel;
use App\Infrastructure\Eloquents\Models\JobModel;
use App\Infrastructure\Eloquents\Models\PortalModel;
use App\Infrastructure\Eloquents\Models\RequirementModel;
use App\Infrastructure\Eloquents\Models\SourceModel;
use App\Infrastructure\Eloquents\Models\VacancyModel;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

trait CreatesCatalogueData
{
    private function createEmployer(): EmployerModel
    {
        return EmployerModel::factory()->create();
    }

    private function createJob(): JobModel
    {
        return JobModel::factory()->create();
    }

    private function createPortal(): PortalModel
    {
        return PortalModel::factory()->create();
    }

    private function createRequirement(string $title): RequirementModel
    {
        return RequirementModel::factory()->create(['title' => $title]);
    }

    /**
     * @param array<string, int|string|array<int, int|string>|null> $attributes
     */
    private function createVacancy(EmployerModel $employer, string $title, array $attributes = []): VacancyModel
    {
        return VacancyModel::factory()->create([
            'employer_id' => $employer->id,
            'title' => $title,
            ...$attributes,
        ]);
    }

    private function assignToJob(VacancyModel $vacancy, JobModel $job): void
    {
        DB::table('vacancy_job_assignments')->insert([
            'vacancy_id' => $vacancy->id,
            'job_id' => $job->id,
        ]);
    }

    private function assignRequirement(VacancyModel $vacancy, RequirementModel $requirement): void
    {
        DB::table('vacancy_requirement_assignments')->insert([
            'vacancy_id' => $vacancy->id,
            'requirement_id' => $requirement->id,
        ]);
    }

    private function createInterviewer(
        EmployerModel $employer,
        string $fullName,
        ?string $deletedAt = null,
    ): InterviewerModel {
        return InterviewerModel::factory()->create([
            'employer_id' => $employer->id,
            'full_name' => $fullName,
            'deleted_at' => $deletedAt,
        ]);
    }

    private function createSource(
        VacancyModel $vacancy,
        PortalModel $portal,
        string $title,
        DateTimeImmutable $postedAt,
        string $content,
    ): SourceModel {
        $source = SourceModel::factory()->create([
            'vacancy_id' => $vacancy->id,
            'portal_id' => $portal->id,
            'title' => $title,
            'posted_at' => $postedAt,
        ]);

        ContentModel::factory()->create([
            'source_id' => $source->id,
            'value' => $content,
        ]);

        return $source;
    }
}
