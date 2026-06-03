<?php

namespace Tests\Unit\Audit;

use App\Audit\Support\ChangeDiffExtractor;
use App\Audit\Support\JsonSerializer;
use App\Audit\Support\SensitiveDataFilter;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChangeDiffExtractorTest extends TestCase
{
    use RefreshDatabase;

    private ChangeDiffExtractor $extractor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extractor = new ChangeDiffExtractor(
            new SensitiveDataFilter,
            new JsonSerializer,
        );
    }

    public function test_for_updated_returns_only_changed_fields(): void
    {
        $project = Project::factory()->create(['name' => 'Alpha']);
        $project->update(['name' => 'Beta']);

        $diff = $this->extractor->forUpdated($project->fresh());

        $this->assertSame(['name'], $diff['changed']);
        $this->assertSame('Alpha', $diff['old_values']['name']);
        $this->assertSame('Beta', $diff['new_values']['name']);
    }
}
