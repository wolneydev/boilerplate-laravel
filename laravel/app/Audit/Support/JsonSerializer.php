<?php

namespace App\Audit\Support;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use JsonSerializable;
use UnitEnum;

class JsonSerializer
{
    /**
     * @return array<string, mixed>|list<mixed>|null
     */
    public function decode(string $json): mixed
    {
        try {
            return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
    }

    public function normalize(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof Arrayable) {
            return $this->normalize($value->toArray());
        }

        if ($value instanceof Jsonable) {
            return $this->decode($value->toJson()) ?? $value->toJson();
        }

        if ($value instanceof JsonSerializable) {
            return $this->normalize($value->jsonSerialize());
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DateTimeInterface::ATOM);
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if (is_array($value)) {
            $normalized = [];

            foreach ($value as $key => $item) {
                $normalized[$key] = $this->normalize($item);
            }

            return $normalized;
        }

        if (is_object($value)) {
            return $this->normalize((array) $value);
        }

        if (is_resource($value)) {
            return '[resource]';
        }

        return $value;
    }

    public function encode(mixed $value): string
    {
        return json_encode(
            $this->normalize($value),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
        );
    }

    public function truncate(?string $json): ?string
    {
        if ($json === null) {
            return null;
        }

        $max = (int) config('audit.max_payload_bytes', 65535);

        if (strlen($json) <= $max) {
            return $json;
        }

        return substr($json, 0, $max);
    }
}
