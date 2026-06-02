<?php

namespace App\CrudGeneration\DTO;

readonly class FieldDefinition
{
    /**
     * @param  list<string>|null  $enum
     */
    public function __construct(
        public string $name,
        public string $type,
        public bool $nullable = false,
        public bool $unique = false,
        public mixed $default = null,
        public ?string $validation = null,
        public ?array $enum = null,
        public ?string $cast = null,
        public ?string $index = null,
    ) {}
}
