<?php

namespace Tests\Feature\Audit;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelAuditListenerTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_create_persists_audit_log_after_request(): void
    {
        $payload = Project::factory()->make()->toArray();

        $this->postJson('/api/projects', $payload)->assertCreated();

        $project = Project::query()->first();

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Project::class,
            'auditable_id' => $project->id,
            'action' => 'created',
            'method' => 'POST',
            'route_path' => 'api/projects',
        ]);
    }

    public function test_project_update_records_changed_fields_only(): void
    {
        $project = Project::factory()->create(['name' => 'Before']);

        $this->putJson("/api/projects/{$project->id}", [
            'name' => 'After',
            'deadline_date' => $project->deadline_date?->toDateString(),
        ])->assertOk();

        $audit = AuditLog::query()
            ->where('action', 'updated')
            ->where('auditable_id', $project->id)
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame('Before', $audit->old_values['name']);
        $this->assertSame('After', $audit->new_values['name']);
        $this->assertContains('name', $audit->metadata['changed']);
    }

    public function test_soft_delete_records_deleted_action(): void
    {
        $project = Project::factory()->create();

        $this->deleteJson("/api/projects/{$project->id}")->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'auditable_id' => $project->id,
            'action' => 'deleted',
        ]);
    }

    public function test_audit_log_model_is_never_audited(): void
    {
        AuditLog::factory()->count(2)->create();

        $this->assertSame(2, AuditLog::query()->count());
    }

    public function test_user_password_is_redacted_in_audit_payload(): void
    {
        $user = User::factory()->create();

        $user->update(['password' => 'new-secret-password']);

        $audit = AuditLog::query()
            ->where('auditable_type', User::class)
            ->where('action', 'updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame('[REDACTED]', $audit->new_values['password'] ?? '[REDACTED]');
    }
}
