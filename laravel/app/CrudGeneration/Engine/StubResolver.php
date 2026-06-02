<?php

namespace App\CrudGeneration\Engine;

class StubResolver
{
    public function __construct(
        private readonly string $stubsPath,
        private readonly string $domainStubsPath,
    ) {}

    public function resolve(string $stubName, string $domain): string
    {
        $domainPath = rtrim($this->domainStubsPath, '/')."/{$domain}/{$stubName}";

        if (is_file($domainPath)) {
            return $domainPath;
        }

        $defaultPath = rtrim($this->stubsPath, '/')."/{$stubName}";

        if (! is_file($defaultPath)) {
            throw new \InvalidArgumentException("Stub not found: {$stubName}");
        }

        return $defaultPath;
    }
}
