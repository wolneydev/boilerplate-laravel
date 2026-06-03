<?php

namespace Tests\Feature\Project;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        Task::factory()->count(3)->create();

        $response = $this->getJson('/api/tasks');

        $response->assertOk();
    }

    public function test_store_creates_record(): void
    {
        $payload = Task::factory()->make()->toArray();

        $response = $this->postJson('/api/tasks', $payload);

        $response->assertCreated();
        $this->assertDatabaseHas('tasks', ['id' => $response->json('data.id')]);
    }
}
