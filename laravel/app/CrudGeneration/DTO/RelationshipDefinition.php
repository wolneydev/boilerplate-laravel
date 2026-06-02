<?php

namespace App\CrudGeneration\DTO;

readonly class RelationshipDefinition
{
    public function __construct(
        public string $type,
        public string $model,
        public ?string $foreignKey = null,
        public ?string $ownerKey = null,
        public ?string $relationName = null,
    ) {}
}
