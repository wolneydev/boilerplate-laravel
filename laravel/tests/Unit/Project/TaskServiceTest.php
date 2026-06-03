<?php

namespace Tests\Unit\Project;

use App\Services\Project\TaskService;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Mockery;
use Tests\TestCase;

class TaskServiceTest extends TestCase
{
    public function test_service_can_be_instantiated(): void
    {
        $repository = Mockery::mock(TaskRepositoryInterface::class);
        $service = new TaskService($repository);

        $this->assertInstanceOf(TaskService::class, $service);
    }
}
