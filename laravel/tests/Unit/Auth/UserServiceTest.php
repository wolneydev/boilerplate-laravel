<?php

namespace Tests\Unit\Auth;

use App\Services\Auth\UserService;
use App\Repositories\Contracts\UserRepositoryInterface;
use Mockery;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    public function test_service_can_be_instantiated(): void
    {
        $repository = Mockery::mock(UserRepositoryInterface::class);
        $service = new UserService($repository);

        $this->assertInstanceOf(UserService::class, $service);
    }
}
