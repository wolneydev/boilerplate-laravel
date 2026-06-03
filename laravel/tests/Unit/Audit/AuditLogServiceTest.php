<?php

namespace Tests\Unit\Audit;

use App\Repositories\Contracts\AuditLogRepositoryInterface;
use App\Services\Audit\AuditLogService;
use Mockery;
use Tests\TestCase;

class AuditLogServiceTest extends TestCase
{
    public function test_service_can_be_instantiated(): void
    {
        $repository = Mockery::mock(AuditLogRepositoryInterface::class);
        $service = new AuditLogService($repository);

        $this->assertInstanceOf(AuditLogService::class, $service);
    }
}
