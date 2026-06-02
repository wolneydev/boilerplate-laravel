<?php

namespace App\CrudGeneration\Spec;

use App\CrudGeneration\DTO\FieldDefinition;
use App\CrudGeneration\DTO\RelationshipDefinition;
use App\CrudGeneration\DTO\SpecDefinition;
use App\CrudGeneration\Exceptions\SpecException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

class YamlSpecParser
{
    public function parse(string $path, string $domain): SpecDefinition
    {
        try {
            $raw = Yaml::parseFile($path);
        } catch (ParseException $e) {
            throw new SpecException("Invalid YAML in spec: {$e->getMessage()}");
        }

        if (! is_array($raw)) {
            throw new SpecException('Spec must be a YAML mapping at the root level.');
        }

        $entity = (string) ($raw['entity'] ?? '');
        $table = (string) ($raw['table'] ?? '');

        $fields = $this->parseFields($raw['fields'] ?? []);
        $relationships = $this->parseRelationships($raw['relationships'] ?? []);
        $features = array_merge(
            config('crud-generator.default_features', []),
            is_array($raw['features'] ?? null) ? $raw['features'] : []
        );
        $database = is_array($raw['database'] ?? null) ? $raw['database'] : [];

        return new SpecDefinition(
            entity: $entity,
            table: $table,
            domain: $domain,
            specPath: $path,
            fields: $fields,
            relationships: $relationships,
            features: array_map(fn ($v) => (bool) $v, $features),
            database: $database,
            raw: $raw,
        );
    }

    /**
     * @return list<FieldDefinition>
     */
    private function parseFields(mixed $fields): array
    {
        if (! is_array($fields)) {
            throw new SpecException('The "fields" key must be a list of field definitions.');
        }

        $parsed = [];

        foreach ($fields as $index => $field) {
            if (! is_array($field)) {
                throw new SpecException("Field at index {$index} must be a mapping.");
            }

            $name = (string) ($field['name'] ?? '');

            $parsed[] = new FieldDefinition(
                name: $name,
                type: (string) ($field['type'] ?? 'string'),
                nullable: (bool) ($field['nullable'] ?? false),
                unique: (bool) ($field['unique'] ?? false),
                default: $field['default'] ?? null,
                validation: isset($field['validation']) ? (string) $field['validation'] : null,
                enum: isset($field['enum']) && is_array($field['enum']) ? $field['enum'] : null,
                cast: isset($field['cast']) ? (string) $field['cast'] : null,
                index: isset($field['index']) ? (string) $field['index'] : null,
            );
        }

        return $parsed;
    }

    /**
     * @return list<RelationshipDefinition>
     */
    private function parseRelationships(mixed $relationships): array
    {
        if (! is_array($relationships)) {
            throw new SpecException('The "relationships" key must be a list.');
        }

        $parsed = [];

        foreach ($relationships as $index => $relationship) {
            if (! is_array($relationship)) {
                throw new SpecException("Relationship at index {$index} must be a mapping.");
            }

            $parsed[] = new RelationshipDefinition(
                type: (string) ($relationship['type'] ?? ''),
                model: (string) ($relationship['model'] ?? ''),
                foreignKey: isset($relationship['foreign_key']) ? (string) $relationship['foreign_key'] : null,
                ownerKey: isset($relationship['owner_key']) ? (string) $relationship['owner_key'] : null,
                relationName: isset($relationship['name']) ? (string) $relationship['name'] : null,
            );
        }

        return $parsed;
    }
}
