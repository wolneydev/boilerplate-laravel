<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\Task\StoreTaskRequest;
use App\Http\Requests\Project\Task\UpdateTaskRequest;
use App\Http\Resources\Project\TaskResource;
use App\Services\Project\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaskController extends Controller
{
    public function __construct(
        private readonly TaskService $service,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return TaskResource::collection($this->service->paginate());
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $model = $this->service->create($request->validated());

        return (new TaskResource($model))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): TaskResource
    {
        return new TaskResource($this->service->findOrFail($id));
    }

    public function update(UpdateTaskRequest $request, int $id): TaskResource
    {
        return new TaskResource($this->service->update($id, $request->validated()));
    }

    public function destroy(int $id): JsonResponse
    {
        $this->service->delete($id);

        return response()->json(null, 204);
    }
}
