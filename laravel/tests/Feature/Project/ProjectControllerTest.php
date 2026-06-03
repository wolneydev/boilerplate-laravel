<?php

namespace Tests\Feature\Project;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        Project::factory()->count(3)->create();

        $response = $this->getJson('/api/projects');

        $response->assertOk();
    }

    public function test_store_creates_record(): void
    {
        $payload = Project::factory()->make()->toArray();

        $response = $this->postJson('/api/projects', $payload);

        $response->assertCreated();
        $this->assertDatabaseHas('projects', ['id' => $response->json('data.id')]);
    }
}
