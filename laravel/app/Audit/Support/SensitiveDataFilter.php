<?php

namespace App\Audit\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class SensitiveDataFilter
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function filterArray(array $data, ?Model $model = null): array
    {
        $sensitive = $this->sensitiveKeys($model);
        $filtered = [];

        foreach ($data as $key => $value) {
            if ($this->isSensitiveKey((string) $key, $sensitive)) {
                $filtered[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $nested = $this->filterArray($value, $model);
                if ($nested !== []) {
                    $filtered[$key] = $nested;
                }

                continue;
            }

            $filtered[$key] = $value;
        }

        return $filtered;
    }

    /**
     * @return list<string>
     */
    public function sensitiveKeys(?Model $model = null): array
    {
        $keys = config('audit.sensitive_attributes', []);

        if ($model !== null) {
            $keys = array_merge($keys, $this->hiddenAttributes($model));

            if (method_exists($model, 'auditExcludedAttributes')) {
                $keys = array_merge($keys, $model->auditExcludedAttributes());
            }
        }

        return array_values(array_unique(array_map(
            fn (string $key): string => strtolower($key),
            $keys,
        )));
    }

    /**
     * @return array<string, string>
     */
    public function filterHeaders(Request $request): array
    {
        $sensitive = array_map(
            fn (string $header): string => strtolower($header),
            config('audit.sensitive_headers', []),
        );

        $headers = [];

        foreach ($request->headers->all() as $name => $values) {
            $normalized = strtolower((string) $name);
            $headers[$name] = in_array($normalized, $sensitive, true)
                ? ['[REDACTED]']
                : $values;
        }

        return $headers;
    }

    /**
     * @return list<string>
     */
    private function hiddenAttributes(Model $model): array
    {
        if (property_exists($model, 'hidden') && is_array($model->hidden)) {
            return $model->hidden;
        }

        return [];
    }

    /**
     * @param  list<string>  $sensitive
     */
    private function isSensitiveKey(string $key, array $sensitive): bool
    {
        $normalized = strtolower($key);

        foreach ($sensitive as $pattern) {
            if ($normalized === $pattern) {
                return true;
            }

            if (str_contains($normalized, $pattern)) {
                return true;
            }
        }

        return false;
    }
}
