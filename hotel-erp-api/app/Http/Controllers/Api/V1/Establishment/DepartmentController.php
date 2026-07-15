<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Establishment\Actions\CreateDepartmentAction;
use App\Domain\Establishment\Actions\Inputs\CreateDepartmentInput;
use App\Domain\Establishment\Models\Department;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Establishment\CreateDepartmentRequest;
use App\Http\Resources\Establishment\DepartmentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;

/**
 * Departments API — internal organizational units within an
 * establishment (Reception, Housekeeping, F&B, ...).
 */
final class DepartmentController extends Controller
{
public function index(Request $request): JsonResponse
    {
        $query = Department::query()
            ->when($request->query('code'), fn ($q, $c) => $q->where('code', $c))
            ->when($request->query('is_operational') !== null, fn ($q) => $q->where('is_operational', (bool) $request->query('is_operational')))
            ->withCount('terminals')
            ->orderBy('name');

        return DepartmentResource::collection($query->cursorPaginate(100))->response();
    }

    public function show(string $id): JsonResponse
    {
        $department = Department::withCount('terminals')->findOrFail($id);

        Gate::authorize('view', $department);

        return (new DepartmentResource($department))->response();
    }

    public function store(CreateDepartmentRequest $request, CreateDepartmentAction $action): JsonResponse
    {
        Gate::authorize('create', Department::class);

        $input = CreateDepartmentInput::fromRequest($request, App::make(\App\Support\Tenancy\Contracts\TenancyContext::class));

        $department = $action->execute($input);

        return (new DepartmentResource($department))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $department = Department::findOrFail($id);
        Gate::authorize('update', $department);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:128'],
            'color' => ['sometimes', 'nullable', 'string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_operational' => ['sometimes', 'boolean'],
            'settings' => ['sometimes', 'nullable', 'array'],
        ]);

        $department->update($data);

        return (new DepartmentResource($department->refresh()))->response();
    }

    public function destroy(string $id): JsonResponse
    {
        $department = Department::findOrFail($id);
        Gate::authorize('delete', $department);

        $department->delete();

        return response()->json(null, 204);
    }
}
