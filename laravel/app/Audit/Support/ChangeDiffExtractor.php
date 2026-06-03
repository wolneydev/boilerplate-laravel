<?php

namespace App\Audit\Support;

use Illuminate\Database\Eloquent\Model;

class ChangeDiffExtractor
{
    public function __construct(
        private readonly SensitiveDataFilter $filter,
        private readonly JsonSerializer $jsonSerializer,
    ) {}

    /**
     * @return array{
     *     old_values: array<string, mixed>|null,
     *     new_values: array<string, mixed>|null,
     *     changed: list<string>,
     * }
     */
    public function forCreated(Model $model): array
    {
        $attributes = $this->attributes($model);

        return [
            'old_values' => null,
            'new_values' => $this->nonEmpty($attributes),
            'changed' => array_keys($attributes),
        ];
    }

    /**
     * @return array{
     *     old_values: array<string, mixed>|null,
     *     new_values: array<string, mixed>|null,
     *     changed: list<string>,
     * }
     */
    public function forUpdated(Model $model): array
    {
        $changed = array_keys($model->getChanges());
        $changed = array_values(array_diff($changed, ['updated_at', 'created_at']));

        if ($changed === []) {
            return [
                'old_values' => null,
                'new_values' => null,
                'changed' => [],
            ];
        }

        $old = [];
        $new = [];

        foreach ($changed as $attribute) {
            $old[$attribute] = $this->normalizeValue($model->getOriginal($attribute));
            $new[$attribute] = $this->normalizeValue($model->getAttribute($attribute));
        }

        $old = $this->filter->filterArray($old, $model);
        $new = $this->filter->filterArray($new, $model);

        return [
            'old_values' => $this->nonEmpty($old),
            'new_values' => $this->nonEmpty($new),
            'changed' => $changed,
        ];
    }

    /**
     * @return array{
     *     old_values: array<string, mixed>|null,
     *     new_values: array<string, mixed>|null,
     *     changed: list<string>,
     * }
     */
    public function forDeleted(Model $model): array
    {
        $attributes = $this->attributes($model, includeRelations: false);

        return [
            'old_values' => $this->nonEmpty($attributes),
            'new_values' => null,
            'changed' => array_keys($attributes),
        ];
    }

    /**
     * @return array{
     *     old_values: array<string, mixed>|null,
     *     new_values: array<string, mixed>|null,
     *     changed: list<string>,
     * }
     */
    public function forRestored(Model $model): array
    {
        $attributes = $this->attributes($model);

        return [
            'old_values' => null,
            'new_values' => $this->nonEmpty($attributes),
            'changed' => array_keys($attributes),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(Model $model, bool $includeRelations = true): array
    {
        $raw = $model->getAttributes();

        if (! $includeRelations) {
            return $this->filter->filterArray(
                $this->normalizeAttributeArray($raw),
                $model,
            );
        }

        return $this->filter->filterArray(
            $this->normalizeAttributeArray($raw),
            $model,
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalizeAttributeArray(array $attributes): array
    {
        $normalized = [];

        foreach ($attributes as $key => $value) {
            $normalized[$key] = $this->normalizeValue($value);
        }

        return $normalized;
    }

    private function normalizeValue(mixed $value): mixed
    {
        return $this->jsonSerializer->normalize($value);
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>|null
     */
    private function nonEmpty(?array $values): ?array
    {
        if ($values === null || $values === []) {
            return null;
        }

        return $values;
    }
}
