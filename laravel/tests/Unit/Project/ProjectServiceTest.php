<?php

namespace Tests\Unit\Project;

use App\Services\Project\ProjectService;
use App\Repositories\Contracts\ProjectRepositoryInterface;
use Mockery;
use Tests\TestCase;

class ProjectServiceTest extends TestCase
{
    public function test_service_can_be_instantiated(): void
    {
        $repository = Mockery::mock(ProjectRepositoryInterface::class);
        $service = new ProjectService($repository);

        $this->assertInstanceOf(ProjectService::class, $service);
    }
}
