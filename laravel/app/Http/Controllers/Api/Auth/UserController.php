<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\User\StoreUserRequest;
use App\Http\Requests\Auth\User\UpdateUserRequest;
use App\Http\Resources\Auth\UserResource;
use App\Services\Auth\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $service,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection($this->service->paginate());
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $model = $this->service->create($request->validated());

        return (new UserResource($model))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): UserResource
    {
        return new UserResource($this->service->findOrFail($id));
    }

    public function update(UpdateUserRequest $request, int $id): UserResource
    {
        return new UserResource($this->service->update($id, $request->validated()));
    }

    public function destroy(int $id): JsonResponse
    {
        $this->service->delete($id);

        return response()->json(null, 204);
    }
}
