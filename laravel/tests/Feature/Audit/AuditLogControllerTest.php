<?php

namespace Tests\Feature\Audit;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        AuditLog::factory()->count(3)->create();

        $response = $this->getJson('/api/audit-logs');

        $response->assertOk();
    }

    public function test_store_creates_record(): void
    {
        $payload = AuditLog::factory()->make()->toArray();

        $response = $this->postJson('/api/audit-logs', $payload);

        $response->assertCreated();
        $this->assertDatabaseHas('audit_logs', ['id' => $response->json('data.id')]);
    }
}
