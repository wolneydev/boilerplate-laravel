<?php

namespace Tests\Unit\Audit;

use App\Audit\Support\ChangeDiffExtractor;
use App\Audit\Support\JsonSerializer;
use App\Audit\Support\SensitiveDataFilter;
use App\Models\User;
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
        $user = User::factory()->create(['name' => 'Alpha']);
        $diff = null;

        User::updated(function (User $updatedUser) use (&$diff): void {
            $diff = $this->extractor->forUpdated($updatedUser);
        });

        $user->update(['name' => 'Beta']);

        $this->assertNotNull($diff);
        $this->assertSame(['name'], $diff['changed']);
        $this->assertSame('Alpha', $diff['old_values']['name']);
        $this->assertSame('Beta', $diff['new_values']['name']);
    }
}
