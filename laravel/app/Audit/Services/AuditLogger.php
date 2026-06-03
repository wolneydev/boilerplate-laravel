<?php

namespace App\Audit\Services;

use App\Audit\Context\AuditContext;
use App\Audit\Jobs\PersistAuditLogJob;
use App\Audit\Support\AuditPayloadBuilder;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class AuditLogger
{
    private static bool $persisting = false;

    public function __construct(
        private readonly AuditPayloadBuilder $payloadBuilder,
        private readonly AuditContext $auditContext,
    ) {}

    public function log(Model $model, string $action): void
    {
        if (! config('audit.enabled', true)) {
            return;
        }

        if (self::$persisting || $this->shouldSkip($model)) {
            return;
        }

        try {
            $payload = $this->payloadBuilder->build($model, $action);

            if ($action === 'updated' && $payload['old_values'] === null && $payload['new_values'] === null) {
                return;
            }

            if ($this->auditContext->shouldDeferPersistence()) {
                $this->auditContext->defer($payload);

                return;
            }

            if (config('audit.queue', false)) {
                $connection = config('audit.connection');
                $pending = PersistAuditLogJob::dispatch($payload);

                if (is_string($connection) && $connection !== '') {
                    $pending->onConnection($connection);
                }

                return;
            }

            $this->persist($payload);
        } catch (\Throwable $exception) {
            Log::warning('audit.log_failed', [
                'model' => $model::class,
                'action' => $action,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function persist(array $payload): void
    {
        if (self::$persisting) {
            return;
        }

        self::$persisting = true;

        try {
            AuditLog::withoutEvents(function () use ($payload): void {
                AuditLog::query()->create($payload);
            });
        } finally {
            self::$persisting = false;
        }
    }

    public function flushDeferred(): void
    {
        foreach ($this->auditContext->releaseDeferred() as $payload) {
            $merged = $this->auditContext->mergeHttpSnapshot($payload);

            if (config('audit.queue', false)) {
                $connection = config('audit.connection');
                $pending = PersistAuditLogJob::dispatch($merged);

                if (is_string($connection) && $connection !== '') {
                    $pending->onConnection($connection);
                }

                continue;
            }

            $this->persist($merged);
        }
    }

    private function shouldSkip(Model $model): bool
    {
        if ($model instanceof AuditLog) {
            return true;
        }

        if ($this->modelHasAuditDisabled($model)) {
            return true;
        }

        $excluded = config('audit.exclude_models', []);

        return in_array($model::class, $excluded, true);
    }

    private function modelHasAuditDisabled(Model $model): bool
    {
        if (! property_exists($model, 'auditDisabled')) {
            return false;
        }

        return (bool) (new \ReflectionClass($model))->getStaticPropertyValue('auditDisabled');
    }
}
