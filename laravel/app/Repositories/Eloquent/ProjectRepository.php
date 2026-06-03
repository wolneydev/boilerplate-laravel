<?php

namespace App\Repositories\Eloquent;

use App\Models\Project;
use App\Repositories\Contracts\ProjectRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProjectRepository implements ProjectRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Project::query()->latest()->paginate($perPage);
    }

    public function findOrFail(int $id): Project
    {
        return Project::query()->findOrFail($id);
    }

    public function create(array $data): Project
    {
        return Project::query()->create($data);
    }

    public function update(int $id, array $data): Project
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
