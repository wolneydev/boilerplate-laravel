<?php

namespace Tests\Unit\Audit;

use App\Audit\Support\SensitiveDataFilter;
use Tests\TestCase;

class SensitiveDataFilterTest extends TestCase
{
    public function test_redacts_sensitive_attributes(): void
    {
        $filter = new SensitiveDataFilter;

        $filtered = $filter->filterArray([
            'email' => 'user@example.com',
            'password' => 'secret',
            'token' => 'abc',
        ]);

        $this->assertSame('user@example.com', $filtered['email']);
        $this->assertSame('[REDACTED]', $filtered['password']);
        $this->assertSame('[REDACTED]', $filtered['token']);
    }
}
