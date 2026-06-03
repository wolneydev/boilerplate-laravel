<?php

namespace App\Http\Controllers\Api\Audit;

use App\Http\Controllers\Controller;
use App\Http\Requests\Audit\AuditLog\StoreAuditLogRequest;
use App\Http\Requests\Audit\AuditLog\UpdateAuditLogRequest;
use App\Http\Resources\Audit\AuditLogResource;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuditLogController extends Controller
{
    public function __construct(
        private readonly AuditLogService $service,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return AuditLogResource::collection($this->service->paginate());
    }

    public function store(StoreAuditLogRequest $request): JsonResponse
    {
        $model = $this->service->create($request->validated());

        return (new AuditLogResource($model))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): AuditLogResource
    {
        return new AuditLogResource($this->service->findOrFail($id));
    }

    public function update(UpdateAuditLogRequest $request, int $id): AuditLogResource
    {
        return new AuditLogResource($this->service->update($id, $request->validated()));
    }

    public function destroy(int $id): JsonResponse
    {
        $this->service->delete($id);

        return response()->json(null, 204);
    }
}
