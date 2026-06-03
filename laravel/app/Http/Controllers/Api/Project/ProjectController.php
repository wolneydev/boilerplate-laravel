<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\Project\StoreProjectRequest;
use App\Http\Requests\Project\Project\UpdateProjectRequest;
use App\Http\Resources\Project\ProjectResource;
use App\Services\Project\ProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $service,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return ProjectResource::collection($this->service->paginate());
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $model = $this->service->create($request->validated());

        return (new ProjectResource($model))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): ProjectResource
    {
        return new ProjectResource($this->service->findOrFail($id));
    }

    public function update(UpdateProjectRequest $request, int $id): ProjectResource
    {
        return new ProjectResource($this->service->update($id, $request->validated()));
    }

    public function destroy(int $id): JsonResponse
    {
        $this->service->delete($id);

        return response()->json(null, 204);
    }
}
