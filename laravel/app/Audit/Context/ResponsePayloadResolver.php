<?php

namespace App\Audit\Context;

use App\Audit\Support\JsonSerializer;
use App\Audit\Support\SensitiveDataFilter;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ResponsePayloadResolver
{
    public function __construct(
        private readonly SensitiveDataFilter $filter,
        private readonly JsonSerializer $jsonSerializer,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function resolve(?Response $response): ?array
    {
        if ($response === null) {
            return null;
        }

        if (! $response instanceof JsonResponse) {
            return null;
        }

        $content = $response->getContent();

        if (! is_string($content) || $content === '') {
            return null;
        }

        $decoded = $this->jsonSerializer->decode($content);

        if (! is_array($decoded)) {
            return null;
        }

        $filtered = $this->filter->filterArray($decoded);

        return $filtered === [] ? null : $filtered;
    }
}
