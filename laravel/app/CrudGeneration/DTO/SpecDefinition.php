<?php

namespace App\CrudGeneration\DTO;

readonly class SpecDefinition
{
    /**
     * @param  list<FieldDefinition>  $fields
     * @param  list<RelationshipDefinition>  $relationships
     * @param  array<string, bool>  $features
     * @param  array<string, mixed>  $database
     */
    public function __construct(
        public string $entity,
        public string $table,
        public string $domain,
        public string $specPath,
        public array $fields,
        public array $relationships,
        public array $features,
        public array $database,
        public array $raw = [],
    ) {}

    public function usesSoftDeletes(): bool
    {
        return (bool) ($this->database['soft_deletes'] ?? false);
    }

    public function usesTimestamps(): bool
    {
        return ($this->database['timestamps'] ?? true) !== false;
    }

    public function usesUuid(): bool
    {
        return (bool) ($this->database['uuid'] ?? false);
    }

    public function featureEnabled(string $feature): bool
    {
        return (bool) ($this->features[$feature] ?? false);
    }

    public function entitySnake(): string
    {
        return str($this->entity)->snake()->toString();
    }

    public function entityPlural(): string
    {
        return str($this->entity)->plural()->toString();
    }

    public function tableSingular(): string
    {
        return str($this->table)->singular()->toString();
    }

    public function routeName(): string
    {
        return str($this->domain.'.'.$this->entitySnake())->replace('_', '-')->toString();
    }

    public function routePrefix(): string
    {
        return $this->domain.'/'.str($this->table)->replace('_', '-');
    }
}
