<?php

namespace App\Audit\Concerns;

trait Auditable
{
    /**
     * @return list<string>
     */
    public function auditExcludedAttributes(): array
    {
        return [];
    }
}
