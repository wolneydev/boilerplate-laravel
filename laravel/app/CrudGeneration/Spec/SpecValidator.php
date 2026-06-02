<?php

namespace App\CrudGeneration\Spec;

use App\CrudGeneration\DTO\FieldDefinition;
use App\CrudGeneration\DTO\RelationshipDefinition;
use App\CrudGeneration\DTO\SpecDefinition;
use App\CrudGeneration\Exceptions\SpecException;

class SpecValidator
{
    public function validate(SpecDefinition $spec): void
    {
        $errors = [];

        if ($spec->entity === '') {
            $errors[] = 'The "entity" key is required and cannot be empty.';
        }

        if ($spec->table === '') {
            $errors[] = 'The "table" key is required and cannot be empty.';
        }

        if ($spec->fields === []) {
            $errors[] = 'At least one field must be defined under "fields".';
        }

        $errors = array_merge($errors, $this->validateFields($spec->fields));
        $errors = array_merge($errors, $this->validateRelationships($spec->relationships));
        $errors = array_merge($errors, $this->validateFeatures($spec));

        if ($errors !== []) {
            throw new SpecException('Spec validation failed.', $errors);
        }
    }

    /**
     * @param  list<FieldDefinition>  $fields
     * @return list<string>
     */
    private function validateFields(array $fields): array
    {
        $errors = [];
        $names = [];
        $supported = config('crud-generator.supported_field_types', []);

        foreach ($fields as $field) {
            if ($field->name === '') {
                $errors[] = 'Each field must have a non-empty "name".';

                continue;
            }

            if (isset($names[$field->name])) {
                $errors[] = "Duplicate field name \"{$field->name}\".";
            }

            $names[$field->name] = true;

            if (! in_array($field->type, $supported, true)) {
                $errors[] = "Invalid field type \"{$field->type}\" for field \"{$field->name}\". Supported: ".implode(', ', $supported).'.';
            }

            if ($field->type === 'enum' && ($field->enum === null || $field->enum === [])) {
                $errors[] = "Field \"{$field->name}\" with type \"enum\" must define an \"enum\" list.";
            }
        }

        return $errors;
    }

    /**
     * @param  list<RelationshipDefinition>  $relationships
     * @return list<string>
     */
    private function validateRelationships(array $relationships): array
    {
        $errors = [];
        $supported = config('crud-generator.supported_relationship_types', []);

        foreach ($relationships as $relationship) {
            if ($relationship->type === '') {
                $errors[] = 'Each relationship must define a "type".';

                continue;
            }

            if (! in_array($relationship->type, $supported, true)) {
                $errors[] = "Invalid relationship type \"{$relationship->type}\". Supported: ".implode(', ', $supported).'.';
            }

            if ($relationship->model === '') {
                $errors[] = "Relationship of type \"{$relationship->type}\" must define a \"model\".";
            }

            if (in_array($relationship->type, ['belongsTo', 'hasMany', 'hasOne'], true)
                && $relationship->foreignKey === null
                && $relationship->type === 'belongsTo') {
                // foreign key inferred — valid
            }
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function validateFeatures(SpecDefinition $spec): array
    {
        $errors = [];

        if ($spec->featureEnabled('repository') && ! $spec->featureEnabled('service')) {
            $errors[] = 'Feature "repository" requires "service" to be enabled.';
        }

        if ($spec->featureEnabled('controller') && ! $spec->featureEnabled('service')) {
            $errors[] = 'Feature "controller" requires "service" to be enabled.';
        }

        if ($spec->usesUuid() && ! $spec->featureEnabled('migration')) {
            $errors[] = 'UUID primary keys require "migration" feature to be enabled.';
        }

        return $errors;
    }
}
