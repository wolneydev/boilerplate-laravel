<?php

namespace App\CrudGeneration\Engine;

class StubEngine
{
    public function render(string $content, array $context): string
    {
        $content = $this->processConditionals($content, $context);
        $content = $this->processLoops($content, $context);
        $content = $this->processPlaceholders($content, $context);

        return $content;
    }

    private function processConditionals(string $content, array $context): string
    {
        $pattern = '/@if\s*\(\s*([^)]+)\s*\)(.*?)@endif/s';

        return (string) preg_replace_callback($pattern, function (array $matches) use ($context) {
            $condition = trim($matches[1]);
            $body = $matches[2];

            return $this->evaluateCondition($condition, $context) ? $body : '';
        }, $content);
    }

    private function processLoops(string $content, array $context): string
    {
        $pattern = '/@foreach\s*\(\s*([^)]+)\s*\)(.*?)@endforeach/s';

        return (string) preg_replace_callback($pattern, function (array $matches) use ($context) {
            [$collectionExpr, $body] = [$matches[1], $matches[2]];

            if (! preg_match('/^(\w+)\s+as\s+(\w+)$/', trim($collectionExpr), $parts)) {
                return '';
            }

            $items = $context[$parts[1]] ?? [];

            if (! is_iterable($items)) {
                return '';
            }

            $output = '';

            foreach ($items as $item) {
                $loopContext = array_merge($context, [
                    $parts[2] => is_array($item) ? $item : $this->objectToArray($item),
                ]);

                if (! is_array($loopContext[$parts[2]]) && is_object($item)) {
                    $loopContext[$parts[2]] = $this->objectToArray($item);
                }

                $renderedBody = $body;

                if (is_object($item)) {
                    foreach (get_object_vars($item) as $key => $value) {
                        $renderedBody = str_replace('{{ '.$parts[2].'.'.$key.' }}', (string) $value, $renderedBody);
                        $renderedBody = str_replace('{{'.$parts[2].'.'.$key.'}}', (string) $value, $renderedBody);
                    }
                }

                $output .= $this->processPlaceholders($renderedBody, $loopContext);
            }

            return $output;
        }, $content);
    }

    private function processPlaceholders(string $content, array $context): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/',
            function (array $matches) use ($context) {
                $value = $this->resolveDotNotation($matches[1], $context);

                if (is_array($value)) {
                    return $this->formatArrayValue($value);
                }

                return (string) ($value ?? '');
            },
            $content
        );
    }

    private function evaluateCondition(string $condition, array $context): bool
    {
        if (str_contains($condition, '||')) {
            foreach (explode('||', $condition) as $part) {
                if ($this->evaluateCondition(trim($part), $context)) {
                    return true;
                }
            }

            return false;
        }

        if (str_contains($condition, '&&')) {
            foreach (explode('&&', $condition) as $part) {
                if (! $this->evaluateCondition(trim($part), $context)) {
                    return false;
                }
            }

            return true;
        }

        $negated = false;

        if (str_starts_with($condition, '!')) {
            $negated = true;
            $condition = ltrim(substr($condition, 1));
        }

        $value = $this->resolveDotNotation($condition, $context);
        $result = (bool) $value;

        return $negated ? ! $result : $result;
    }

    private function resolveDotNotation(string $key, array $context): mixed
    {
        $segments = explode('.', $key);
        $current = $context;

        foreach ($segments as $segment) {
            if (is_array($current) && array_key_exists($segment, $current)) {
                $current = $current[$segment];

                continue;
            }

            if (is_object($current) && isset($current->{$segment})) {
                $current = $current->{$segment};

                continue;
            }

            return null;
        }

        return $current;
    }

    /**
     * @param  array<mixed>  $value
     */
    private function formatArrayValue(array $value): string
    {
        if ($value === array_values($value) && $this->isListOfScalars($value)) {
            return "['".implode("', '", array_map('strval', $value))."']";
        }

        return var_export($value, true);
    }

    /**
     * @param  array<mixed>  $value
     */
    private function isListOfScalars(array $value): bool
    {
        foreach ($value as $item) {
            if (! is_scalar($item)) {
                return false;
            }
        }

        return true;
    }

    private function objectToArray(object $object): array
    {
        return get_object_vars($object);
    }
}
