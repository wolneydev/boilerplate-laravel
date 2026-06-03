<?php

namespace App\Audit\Observers;

use App\Audit\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AuditObserver
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function created(Model $model): void
    {
        $this->auditLogger->log($model, 'created');
    }

    public function updated(Model $model): void
    {
        if ($model->wasChanged() === false) {
            return;
        }

        $this->auditLogger->log($model, 'updated');
    }

    public function deleted(Model $model): void
    {
        $usesSoftDeletes = in_array(SoftDeletes::class, class_uses_recursive($model), true);

        if ($usesSoftDeletes && ! $model->isForceDeleting()) {
            $this->auditLogger->log($model, 'deleted');

            return;
        }

        if (! $usesSoftDeletes) {
            $this->auditLogger->log($model, 'deleted');
        }
    }

    public function restored(Model $model): void
    {
        $this->auditLogger->log($model, 'restored');
    }

    public function forceDeleted(Model $model): void
    {
        $this->auditLogger->log($model, 'force_deleted');
    }
}
