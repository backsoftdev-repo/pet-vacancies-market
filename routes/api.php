<?php

declare(strict_types=1);

use App\Presentation\Http\Controllers\GetJobsByIdsController;
use App\Presentation\Http\Controllers\GetLocationsController;
use App\Presentation\Http\Controllers\GetVacanciesByJobIdController;
use App\Presentation\Http\Controllers\GetVacancyByIdController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', function (): array {
        return ['status' => 'ok'];
    });

    // TEMPORARY HACK: POST is kept alongside QUERY until clients migrate.
    // Must be removed once every consumer sends QUERY (OpenAPI documents QUERY only).
    Route::match(['QUERY', 'POST'], '/vacancies', GetVacanciesByJobIdController::class);

    // TEMPORARY HACK: POST is kept alongside QUERY until clients migrate.
    // Must be removed once every consumer sends QUERY (OpenAPI documents QUERY only).
    Route::match(['QUERY', 'POST'], '/jobs', GetJobsByIdsController::class);

    Route::get('/vacancy/{id}', GetVacancyByIdController::class);

    Route::get('/locations', GetLocationsController::class);
});
