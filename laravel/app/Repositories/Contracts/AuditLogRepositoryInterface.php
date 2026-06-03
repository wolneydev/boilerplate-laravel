<?php

namespace App\Repositories\Contracts;

use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AuditLogRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator;

    public function findOrFail(int $id): AuditLog;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): AuditLog;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): AuditLog;

    public function delete(int $id): void;
}
