<?php

namespace App\Audit\Contracts;

interface Auditable
{
    /**
     * Additional attribute names to redact from audit payloads for this model.
     *
     * @return list<string>
     */
    public function auditExcludedAttributes(): array;
}
