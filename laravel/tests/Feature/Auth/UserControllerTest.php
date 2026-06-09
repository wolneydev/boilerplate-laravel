<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        User::factory()->count(3)->create();

        $response = $this->getJson('/api/users');

        $response->assertOk();
    }

    public function test_store_creates_record(): void
    {
        $payload = array_merge(
            User::factory()->make()->only(['name', 'email']),
            ['password' => 'password'],
        );

        $response = $this->postJson('/api/users', $payload);

        $response->assertCreated();
        $this->assertDatabaseHas('users', ['id' => $response->json('data.id')]);
    }
}
