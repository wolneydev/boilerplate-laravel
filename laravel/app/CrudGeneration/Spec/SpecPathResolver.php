<?php

namespace App\CrudGeneration\Spec;

class SpecPathResolver
{
    public function __construct(
        private readonly string $specsBasePath,
    ) {}

    /**
     * @return array{domain: string, entity: string, path: string}
     */
    public function resolve(string $argument): array
    {
        $argument = trim($argument, '/');

        if (! preg_match('#^[a-z0-9_-]+/[a-z0-9_-]+$#', $argument)) {
            throw new \InvalidArgumentException(
                "Invalid spec reference \"{$argument}\". Expected format: domain/entity (e.g. auth/user)."
            );
        }

        [$domain, $entity] = explode('/', $argument, 2);

        $path = rtrim($this->specsBasePath, '/')."/{$domain}/{$entity}.yaml";

        if (! is_file($path)) {
            $alt = rtrim($this->specsBasePath, '/')."/{$domain}/{$entity}.yml";

            if (is_file($alt)) {
                $path = $alt;
            } else {
                throw new \InvalidArgumentException(
                    "Spec file not found: {$path}"
                );
            }
        }

        return [
            'domain' => $domain,
            'entity' => $entity,
            'path' => $path,
        ];
    }
}
