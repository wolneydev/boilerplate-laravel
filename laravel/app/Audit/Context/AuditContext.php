<?php

namespace App\Audit\Context;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context as LaravelContext;
use Symfony\Component\HttpFoundation\Response;

class AuditContext
{
    private ?float $startedAt = null;

    private ?Request $request = null;

    private ?Response $response = null;

    private bool $deferPersistence = false;

    /** @var list<array<string, mixed>> */
    private array $deferredPayloads = [];

    /** @var array<string, mixed> */
    private array $metadata = [];

    public function start(): void
    {
        $this->startedAt = microtime(true);
        $this->deferPersistence = true;
    }

    public function shouldDeferPersistence(): bool
    {
        return $this->deferPersistence;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function defer(array $payload): void
    {
        $this->deferredPayloads[] = $payload;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function releaseDeferred(): array
    {
        $deferred = $this->deferredPayloads;
        $this->deferredPayloads = [];
        $this->deferPersistence = false;

        return $deferred;
    }

    public function setRequest(Request $request): void
    {
        $this->request = $request;
        $this->pushToLaravelContext();
    }

    public function setResponse(Response $response): void
    {
        $this->response = $response;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function mergeMetadata(array $metadata): void
    {
        $this->metadata = array_merge($this->metadata, $metadata);
        $this->pushToLaravelContext();
    }

    public function request(): ?Request
    {
        return $this->request ?? $this->requestFromLaravelContext();
    }

    public function response(): ?Response
    {
        return $this->response;
    }

    public function executionTimeMs(): ?int
    {
        if ($this->startedAt === null) {
            return $this->intFromContext('audit.execution_time_ms');
        }

        return (int) round((microtime(true) - $this->startedAt) * 1000);
    }

    /**
     * @return array<string, mixed>
     */
    public function metadata(): array
    {
        return array_merge(
            $this->metadataFromLaravelContext(),
            $this->metadata,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function httpSnapshot(): array
    {
        $this->hydrateFromLaravelContext();

        $request = $this->request();

        return [
            'route_name' => $request?->route()?->getName(),
            'route_path' => $request?->path() ?? config('audit.default_route_path'),
            'method' => $request?->method() ?? config('audit.default_method'),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'request_payload' => $request ? app(RequestPayloadResolver::class)->resolve($request) : null,
            'response_payload' => app(ResponsePayloadResolver::class)->resolve($this->response()),
            'status_code' => $this->response()?->getStatusCode(),
            'execution_time_ms' => $this->executionTimeMs(),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function mergeHttpSnapshot(array $payload): array
    {
        $http = $this->httpSnapshot();

        $metadata = is_array($payload['metadata'] ?? null)
            ? $payload['metadata']
            : [];

        $metadata = array_merge($metadata, $this->metadata());

        return array_merge($payload, $http, [
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_merge($this->httpSnapshot(), [
            'metadata' => $this->metadata(),
        ]);
    }

    public function pushToLaravelContext(): void
    {
        $request = $this->request;

        LaravelContext::add('audit.route_name', $request?->route()?->getName());
        LaravelContext::add('audit.route_path', $request?->path() ?? config('audit.default_route_path'));
        LaravelContext::add('audit.method', $request?->method() ?? config('audit.default_method'));
        LaravelContext::add('audit.ip_address', $request?->ip());
        LaravelContext::add('audit.user_agent', $request?->userAgent());
        LaravelContext::add('audit.metadata', $this->metadata);

        if ($this->startedAt !== null) {
            LaravelContext::add('audit.execution_time_ms', $this->executionTimeMs());
        }
    }

    /**
     * Hydrate HTTP context when running inside a queue worker.
     */
    public function hydrateFromLaravelContext(): void
    {
        if (! LaravelContext::has('audit.route_path')) {
            return;
        }

        $this->metadata = $this->metadataFromLaravelContext();
    }

    /**
     * @return array<string, mixed>
     */
    private function metadataFromLaravelContext(): array
    {
        $metadata = LaravelContext::get('audit.metadata');

        return is_array($metadata) ? $metadata : [];
    }

    private function requestFromLaravelContext(): ?Request
    {
        if (! LaravelContext::has('audit.route_path')) {
            return null;
        }

        return request();
    }

    private function intFromContext(string $key): ?int
    {
        if (! LaravelContext::has($key)) {
            return null;
        }

        $value = LaravelContext::get($key);

        return is_numeric($value) ? (int) $value : null;
    }
}
