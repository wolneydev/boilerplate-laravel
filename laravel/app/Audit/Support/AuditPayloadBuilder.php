<?php

namespace App\Audit\Support;

use App\Audit\Context\AuditContext;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditPayloadBuilder
{
    public function __construct(
        private readonly AuditContext $context,
        private readonly ChangeDiffExtractor $diffExtractor,
        private readonly SensitiveDataFilter $sensitiveDataFilter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Model $model, string $action): array
    {
        $diff = $this->diffForAction($model, $action);
        $http = $this->context->toArray();
        $identity = $this->resolveAuditableIdentity($model);

        $metadata = array_merge(
            $http['metadata'] ?? [],
            $identity['metadata'],
            [
                'entity' => class_basename($model),
                'entity_class' => $model::class,
                'changed' => $diff['changed'],
                'connection' => $model->getConnectionName(),
                'timestamp' => now()->toIso8601String(),
            ],
        );

        if ($this->context->request() !== null) {
            $metadata['request_headers'] = $this->sensitiveDataFilter->filterHeaders(
                $this->context->request(),
            );
        }

        return [
            'auditable_type' => $model::class,
            'auditable_id' => $identity['auditable_id'],
            'user_id' => $this->resolveUserId(),
            'action' => $action,
            'method' => $http['method'],
            'route_name' => $http['route_name'],
            'route_path' => $http['route_path'],
            'ip_address' => $http['ip_address'],
            'user_agent' => $http['user_agent'],
            'request_payload' => $http['request_payload'],
            'response_payload' => $http['response_payload'],
            'old_values' => $diff['old_values'],
            'new_values' => $diff['new_values'],
            'status_code' => $http['status_code'],
            'execution_time_ms' => $http['execution_time_ms'],
            'metadata' => $metadata === [] ? null : $metadata,
        ];
    }

    /**
     * @return array{
     *     old_values: array<string, mixed>|null,
     *     new_values: array<string, mixed>|null,
     *     changed: list<string>,
     * }
     */
    private function diffForAction(Model $model, string $action): array
    {
        return match ($action) {
            'created' => $this->diffExtractor->forCreated($model),
            'updated' => $this->diffExtractor->forUpdated($model),
            'deleted', 'force_deleted' => $this->diffExtractor->forDeleted($model),
            'restored' => $this->diffExtractor->forRestored($model),
            default => [
                'old_values' => null,
                'new_values' => null,
                'changed' => [],
            ],
        };
    }

    /**
     * @return array{auditable_id: int|null, metadata: array<string, mixed>}
     */
    private function resolveAuditableIdentity(Model $model): array
    {
        $key = $model->getKey();

        if ($key === null) {
            return [
                'auditable_id' => null,
                'metadata' => [],
            ];
        }

        if (is_int($key)) {
            return [
                'auditable_id' => $key,
                'metadata' => [],
            ];
        }

        if (is_string($key) && ctype_digit($key)) {
            return [
                'auditable_id' => (int) $key,
                'metadata' => [],
            ];
        }

        return [
            'auditable_id' => null,
            'metadata' => [
                'auditable_key' => (string) $key,
                'auditable_key_name' => $model->getKeyName(),
            ],
        ];
    }

    private function resolveUserId(): ?int
    {
        $user = Auth::user();

        if (! $user instanceof Authenticatable) {
            return null;
        }

        $id = $user->getAuthIdentifier();

        if ($id === null) {
            return null;
        }

        if (is_int($id)) {
            return $id;
        }

        if (is_string($id) && ctype_digit($id)) {
            return (int) $id;
        }

        return null;
    }
}
