<?php

namespace App\Audit\Context;

use App\Audit\Support\SensitiveDataFilter;
use Illuminate\Http\Request;

class RequestPayloadResolver
{
    public function __construct(
        private readonly SensitiveDataFilter $filter,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function resolve(Request $request): ?array
    {
        $payload = array_merge(
            $request->query->all(),
            $request->request->all(),
        );

        if ($payload === []) {
            return null;
        }

        $filtered = $this->filter->filterArray($payload);

        return $filtered === [] ? null : $filtered;
    }
}
