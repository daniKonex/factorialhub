<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Resources\TenantResource;
use App\Models\Platform\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tenant API Controller
 *
 * CRUD operations for tenant management.
 */
class TenantController extends BaseApiController
{
    /**
     * List all tenants.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Tenant::query();

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        // Search by name
        if ($request->has('q')) {
            $query->where('name', 'like', '%' . $request->input('q') . '%');
        }

        $perPage = $request->input('per_page', 25);
        $tenants = $query->paginate($perPage);

        return $this->paginatedResponse(
            TenantResource::collection($tenants),
            [
                'current_page' => $tenants->currentPage(),
                'per_page' => $tenants->perPage(),
                'total' => $tenants->total(),
                'total_pages' => $tenants->lastPage(),
                'has_more' => $tenants->hasMorePages(),
            ]
        );
    }

    /**
     * Get a single tenant.
     */
    public function show(string $id): JsonResponse
    {
        $tenant = Tenant::find($id);

        if (!$tenant) {
            return $this->errorResponse('Tenant not found', 404);
        }

        return $this->successResponse(new TenantResource($tenant));
    }

    /**
     * Create a new tenant.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|unique:tenants,slug',
            'database_name' => 'nullable|string',
            'settings' => 'nullable|array',
        ]);

        $tenant = new Tenant($validated);

        // Generate database name if not provided
        if (empty($tenant->database_name)) {
            $tenant->database_name = "factorialhub_tenant_{$tenant->id}";
        }

        $tenant->save();

        // Generate API key
        $tenant->generateApiKey();

        return $this->successResponse(
            new TenantResource($tenant),
            'Tenant created successfully',
            [],
            201
        );
    }

    /**
     * Update a tenant.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $tenant = Tenant::find($id);

        if (!$tenant) {
            return $this->errorResponse('Tenant not found', 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'status' => 'sometimes|in:active,inactive,suspended',
            'settings' => 'nullable|array',
        ]);

        $tenant->update($validated);

        return $this->successResponse(
            new TenantResource($tenant),
            'Tenant updated successfully'
        );
    }

    /**
     * Delete a tenant.
     */
    public function destroy(string $id): JsonResponse
    {
        $tenant = Tenant::find($id);

        if (!$tenant) {
            return $this->errorResponse('Tenant not found', 404);
        }

        // Soft delete (data retention policy)
        $tenant->delete();

        return $this->successResponse(
            null,
            'Tenant deleted successfully'
        );
    }

    /**
     * Regenerate tenant API key.
     */
    public function regenerateApiKey(string $id): JsonResponse
    {
        $tenant = Tenant::find($id);

        if (!$tenant) {
            return $this->errorResponse('Tenant not found', 404);
        }

        $apiKey = $tenant->generateApiKey();

        return $this->successResponse([
            'api_key' => $apiKey,
        ], 'API key regenerated successfully');
    }
}
