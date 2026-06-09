<?php

namespace App\CrudGeneration\Context;

use App\CrudGeneration\DTO\FieldDefinition;
use App\CrudGeneration\DTO\RelationshipDefinition;
use App\CrudGeneration\DTO\SpecDefinition;
use Illuminate\Support\Str;

class GenerationContextBuilder
{
    public function build(SpecDefinition $spec): array
    {
        $entity = $spec->entity;
        $domainStudly = Str::studly($spec->domain);
        $entityStudly = Str::studly($entity);

        $fillable = $this->buildFillable($spec);
        $casts = $this->buildCasts($spec);

        return [
            'entity' => $entityStudly,
            'entityVariable' => Str::camel($entity),
            'entitySnake' => $spec->entitySnake(),
            'entityPlural' => $spec->entityPlural(),
            'table' => $spec->table,
            'domain' => $spec->domain,
            'domainStudly' => $domainStudly,
            'namespace' => "App\\{$this->layerNamespace($domainStudly)}",
            'modelNamespace' => 'App\\Models',
            'modelClass' => $entityStudly,
            'serviceNamespace' => "App\\Services\\{$domainStudly}",
            'serviceClass' => "{$entityStudly}Service",
            'repositoryContractNamespace' => 'App\\Repositories\\Contracts',
            'repositoryContractClass' => "{$entityStudly}RepositoryInterface",
            'repositoryNamespace' => 'App\\Repositories\\Eloquent',
            'repositoryClass' => "{$entityStudly}Repository",
            'controllerNamespace' => "App\\Http\\Controllers\\Api\\{$domainStudly}",
            'controllerClass' => "{$entityStudly}Controller",
            'requestNamespace' => "App\\Http\\Requests\\{$domainStudly}\\{$entityStudly}",
            'resourceNamespace' => "App\\Http\\Resources\\{$domainStudly}",
            'resourceClass' => "{$entityStudly}Resource",
            'factoryNamespace' => 'Database\\Factories',
            'factoryClass' => "{$entityStudly}Factory",
            'seederNamespace' => 'Database\\Seeders',
            'seederClass' => "{$entityStudly}Seeder",
            'testFeatureNamespace' => "Tests\\Feature\\{$domainStudly}",
            'testUnitNamespace' => "Tests\\Unit\\{$domainStudly}",
            'routeName' => $spec->routeName(),
            'routePrefix' => $spec->routePrefix(),
            'migrationClass' => 'Create'.Str::studly($spec->table).'Table',
            'migrationFile' => date('Y_m_d_His').'_create_'.$spec->table.'_table.php',
            'fields' => $spec->fields,
            'relationships' => $spec->relationships,
            'features' => $spec->features,
            'database' => $spec->database,
            'fillable' => $fillable,
            'fillablePhp' => $this->formatFillablePhp($fillable),
            'casts' => $casts,
            'castsMethod' => $this->buildCastsMethod($spec),
            'castsPhp' => $this->buildCastsMethod($spec),
            'validationRulesStore' => $this->buildValidationRules($spec, 'store'),
            'validationRulesUpdate' => $this->buildValidationRules($spec, 'update'),
            'migrationFields' => $this->buildMigrationFields($spec),
            'migrationIndexes' => $this->buildMigrationIndexes($spec),
            'relationshipMethods' => $this->buildRelationshipMethods($spec),
            'relationshipImports' => $this->buildRelationshipImports($spec),
            'factoryFields' => $this->buildFactoryFields($spec),
            'resourceFields' => $this->buildResourceFields($spec),
            'requestPayloadStore' => $this->buildRequestPayload($spec),
            'requestPayloadUpdate' => $this->buildRequestPayload($spec, true),
            'imports' => '',
            'usesSoftDeletes' => $spec->usesSoftDeletes(),
            'usesTimestamps' => $spec->usesTimestamps(),
            'usesUuid' => $spec->usesUuid(),
        ];
    }

    private function layerNamespace(string $domainStudly): string
    {
        return $domainStudly;
    }

    /**
     * @param  list<string>  $fillable
     */
    private function formatFillablePhp(array $fillable): string
    {
        $quoted = array_map(fn (string $name) => "'{$name}'", $fillable);

        return '['.implode(', ', $quoted).']';
    }

    /**
     * @return list<string>
     */
    private function buildFillable(SpecDefinition $spec): array
    {
        return array_map(fn (FieldDefinition $f) => $f->name, $spec->fields);
    }

    private function buildCasts(SpecDefinition $spec): array
    {
        $casts = [];

        foreach ($spec->fields as $field) {
            if ($field->cast !== null) {
                $casts[$field->name] = $field->cast;

                continue;
            }

            $inferred = match ($field->type) {
                'boolean' => 'boolean',
                'integer', 'bigint' => 'integer',
                'float', 'decimal' => 'float',
                'date' => 'date',
                'datetime', 'timestamp' => 'datetime',
                'json' => 'array',
                'enum' => $this->enumCastClass($spec, $field),
                default => null,
            };

            if ($inferred !== null) {
                $casts[$field->name] = $inferred;
            }
        }

        return $casts;
    }

    private function buildCastsMethod(SpecDefinition $spec): string
    {
        $casts = $this->buildCasts($spec);

        if ($casts === []) {
            return '';
        }

        $lines = array_map(
            fn (string $key, string $value) => "            '{$key}' => '{$value}',",
            array_keys($casts),
            array_values($casts)
        );

        return implode("\n", $lines);
    }

    private function enumCastClass(SpecDefinition $spec, FieldDefinition $field): string
    {
        $enumName = Str::studly($spec->entity).Str::studly($field->name).'Enum';

        return 'App\\Enums\\'.Str::studly($spec->domain)."\\{$enumName}::class";
    }

    private function buildValidationRules(SpecDefinition $spec, string $mode): string
    {
        $lines = [];

        foreach ($spec->fields as $field) {
            if ($field->validation === null) {
                continue;
            }

            $rules = $field->validation;

            if ($mode === 'update') {
                $rules = str_replace('required|', 'sometimes|', $rules);

                if (preg_match('/unique:([^,|]+),([^,|]+)/', $rules, $matches)) {
                    $rulesWithoutUnique = preg_replace('/\|?unique:[^|]+/', '', $rules) ?? $rules;
                    $rulesWithoutUnique = rtrim($rulesWithoutUnique, '|');
                    $prefix = $rulesWithoutUnique === '' ? '' : "{$rulesWithoutUnique}|";
                    $lines[] = "            '{$field->name}' => '{$prefix}unique:{$matches[1]},{$matches[2]},'.\$this->route('id'),";

                    continue;
                }
            }

            $lines[] = "            '{$field->name}' => '{$rules}',";
        }

        return $lines === [] ? "            // No validation rules defined in spec.\n" : implode("\n", $lines)."\n";
    }

    private function buildMigrationFields(SpecDefinition $spec): string
    {
        $lines = [];
        $belongsToForeignKeys = $this->belongsToForeignKeys($spec);

        if ($spec->usesUuid()) {
            $lines[] = "            \$table->uuid('id')->primary();";
        } else {
            $lines[] = '            $table->id();';
        }

        foreach ($spec->fields as $field) {
            if (in_array($field->name, $belongsToForeignKeys, true)) {
                continue;
            }

            $lines[] = '            '.$this->migrationColumn($field).';';
        }

        foreach ($spec->relationships as $relationship) {
            if ($relationship->type === 'belongsTo') {
                $fk = $relationship->foreignKey ?? Str::snake($relationship->model).'_id';
                $lines[] = '            '.$this->belongsToMigrationColumn($spec, $fk, $relationship).';';
            }
        }

        if ($spec->usesTimestamps()) {
            $lines[] = '            $table->timestamps();';
        }

        if ($spec->usesSoftDeletes()) {
            $lines[] = '            $table->softDeletes();';
        }

        return implode("\n", $lines);
    }

    /**
     * @return list<string>
     */
    private function belongsToForeignKeys(SpecDefinition $spec): array
    {
        $keys = [];

        foreach ($spec->relationships as $relationship) {
            if ($relationship->type === 'belongsTo') {
                $keys[] = $relationship->foreignKey ?? Str::snake($relationship->model).'_id';
            }
        }

        return $keys;
    }

    private function belongsToMigrationColumn(
        SpecDefinition $spec,
        string $foreignKey,
        RelationshipDefinition $relationship,
    ): string {
        $field = $this->fieldByName($spec, $foreignKey);
        $table = Str::snake(Str::pluralStudly($relationship->model));
        $column = "\$table->foreignId('{$foreignKey}')";

        if ($field?->nullable ?? false) {
            $column .= '->nullable()';
        }

        return $column."->constrained('{$table}')".($field?->nullable ?? false ? '->nullOnDelete()' : '');
    }

    private function fieldByName(SpecDefinition $spec, string $name): ?FieldDefinition
    {
        foreach ($spec->fields as $field) {
            if ($field->name === $name) {
                return $field;
            }
        }

        return null;
    }

    private function migrationColumn(FieldDefinition $field): string
    {
        $nullable = $field->nullable ? '->nullable()' : '';
        $unique = $field->unique ? '->unique()' : '';
        $default = $field->default !== null
            ? '->default('.(is_string($field->default) ? "'{$field->default}'" : var_export($field->default, true)).')'
            : '';

        $column = match ($field->type) {
            'string' => "\$table->string('{$field->name}')",
            'text' => "\$table->text('{$field->name}')",
            'integer' => "\$table->integer('{$field->name}')",
            'bigint' => "\$table->bigInteger('{$field->name}')",
            'boolean' => "\$table->boolean('{$field->name}')",
            'date' => "\$table->date('{$field->name}')",
            'datetime' => "\$table->dateTime('{$field->name}')",
            'timestamp' => "\$table->timestamp('{$field->name}')",
            'json' => "\$table->json('{$field->name}')",
            'float' => "\$table->float('{$field->name}')",
            'decimal' => "\$table->decimal('{$field->name}', 10, 2)",
            'uuid' => "\$table->uuid('{$field->name}')",
            'enum' => "\$table->enum('{$field->name}', ".$this->enumArrayExport($field->enum ?? []).')',
            default => "\$table->string('{$field->name}')",
        };

        if ($field->index !== null && $field->index !== '') {
            return $column.$nullable.$default.'->index()';
        }

        return $column.$nullable.$unique.$default;
    }

    /**
     * @param  list<string>  $values
     */
    private function enumArrayExport(array $values): string
    {
        return '['.implode(', ', array_map(fn ($v) => "'{$v}'", $values)).']';
    }

    private function buildMigrationIndexes(SpecDefinition $spec): string
    {
        $lines = [];

        foreach ($spec->fields as $field) {
            if ($field->index !== null && $field->index !== '' && $field->index !== 'true') {
                $lines[] = "            \$table->index('{$field->name}', '{$field->index}');";
            }
        }

        return implode("\n", $lines);
    }

    private function buildRelationshipMethods(SpecDefinition $spec): string
    {
        $methods = [];

        foreach ($spec->relationships as $relationship) {
            $methods[] = $this->relationshipMethod($relationship);
        }

        return implode("\n\n", $methods);
    }

    private function relationshipMethod(RelationshipDefinition $relationship): string
    {
        $modelClass = Str::studly($relationship->model);
        $relationName = $relationship->relationName ?? Str::camel($relationship->model);

        return match ($relationship->type) {
            'belongsTo' => $this->belongsToMethod($relationName, $modelClass, $relationship),
            'hasMany' => "    public function {$relationName}(): \\Illuminate\\Database\\Eloquent\\Relations\\HasMany\n    {\n        return \$this->hasMany({$modelClass}::class);\n    }",
            'hasOne' => "    public function {$relationName}(): \\Illuminate\\Database\\Eloquent\\Relations\\HasOne\n    {\n        return \$this->hasOne({$modelClass}::class);\n    }",
            'belongsToMany' => "    public function {$relationName}(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany\n    {\n        return \$this->belongsToMany({$modelClass}::class);\n    }",
            default => "    // Unsupported relationship: {$relationship->type}",
        };
    }

    private function belongsToMethod(string $relationName, string $modelClass, RelationshipDefinition $relationship): string
    {
        $fk = $relationship->foreignKey ?? Str::snake($relationship->model).'_id';
        $owner = $relationship->ownerKey ?? 'id';

        return "    public function {$relationName}(): \\Illuminate\\Database\\Eloquent\\Relations\\BelongsTo\n    {\n        return \$this->belongsTo({$modelClass}::class, '{$fk}', '{$owner}');\n    }";
    }

    private function buildRelationshipImports(SpecDefinition $spec): string
    {
        if ($spec->relationships === []) {
            return '';
        }

        $models = array_unique(array_map(
            fn (RelationshipDefinition $r) => 'use App\\Models\\'.Str::studly($r->model).';',
            $spec->relationships
        ));

        return implode("\n", $models);
    }

    private function buildFactoryFields(SpecDefinition $spec): string
    {
        $lines = [];

        foreach ($spec->fields as $field) {
            $lines[] = "            '{$field->name}' => ".$this->factoryFaker($field).',';
        }

        return implode("\n", $lines);
    }

    private function factoryFaker(FieldDefinition $field): string
    {
        return match ($field->type) {
            'string' => $field->name === 'email' ? '$this->faker->safeEmail()' : '$this->faker->sentence()',
            'text' => '$this->faker->paragraph()',
            'integer', 'bigint' => '$this->faker->numberBetween(1, 1000)',
            'boolean' => '$this->faker->boolean()',
            'date' => '$this->faker->date()',
            'datetime', 'timestamp' => '$this->faker->dateTime()',
            'json' => '[]',
            'float', 'decimal' => '$this->faker->randomFloat(2, 0, 1000)',
            'uuid' => '$this->faker->uuid()',
            'enum' => "'".($field->enum[0] ?? 'default')."'",
            default => '$this->faker->word()',
        };
    }

    private function buildResourceFields(SpecDefinition $spec): string
    {
        $lines = ["            'id' => \$this->id,"];

        foreach ($spec->fields as $field) {
            $lines[] = "            '{$field->name}' => \$this->{$field->name},";
        }

        return implode("\n", $lines);
    }

    private function buildRequestPayload(SpecDefinition $spec, bool $partial = false): string
    {
        $lines = [];

        foreach ($spec->fields as $field) {
            $prefix = $partial ? '// ' : '';

            $lines[] = "{$prefix}'{$field->name}' => \$validated['{$field->name}'] ?? null,";
        }

        return implode("\n", $lines);
    }
}
