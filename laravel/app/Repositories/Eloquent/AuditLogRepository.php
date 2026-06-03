<?php

namespace App\Repositories\Eloquent;

use App\Models\AuditLog;
use App\Repositories\Contracts\AuditLogRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AuditLogRepository implements AuditLogRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return AuditLog::query()->latest()->paginate($perPage);
    }

    public function findOrFail(int $id): AuditLog
    {
        return AuditLog::query()->findOrFail($id);
    }

    public function create(array $data): AuditLog
    {
        return AuditLog::query()->create($data);
    }

    public function update(int $id, array $data): AuditLog
    {
        $model = $this->findOrFail($id);
        $model->update($data);

        return $model->refresh();
    }

    public function delete(int $id): void
    {
        $this->findOrFail($id)->delete();
    }
}
