<?php

declare(strict_types=1);

namespace Tests\Feature\Presentation\Http;

use Database\Factories\LocationModelFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GetLocationsTest extends TestCase
{
    use RefreshDatabase;

    public function testReturnsLocationsAsNestedTree(): void
    {
        LocationModelFactory::new()->europe()->create();
        LocationModelFactory::new()->albania()->create();
        LocationModelFactory::new()->andorra()->create();
        LocationModelFactory::new()->ukraine()->create();

        $response = $this->getJson('/api/v1/locations');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', LocationModelFactory::EUROPE_ID)
            ->assertJsonPath('data.0.name', 'Europe')
            ->assertJsonPath('data.0.type', 'region')
            ->assertJsonCount(3, 'data.0.children')
            ->assertJsonPath('data.0.children.0.name', 'Albania')
            ->assertJsonPath('data.0.children.1.name', 'Andorra')
            ->assertJsonPath('data.0.children.2.name', 'Ukraine')
            ->assertJsonPath('data.0.children.2.iso_name', 'UA')
            ->assertJsonPath('data.0.children.2.parent_id', LocationModelFactory::EUROPE_ID);
    }

    public function testReturnsEmptyListWhenNoLocationsExist(): void
    {
        $response = $this->getJson('/api/v1/locations');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
