<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Models\Tenant\EntityMapping;
use App\Services\Sync\Mapping\MappingEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Entity Mapping API Controller
 *
 * Manage entity field mappings between providers.
 */
class MappingController extends BaseApiController
{
    public function __construct(
        private MappingEngine $mappingEngine,
    ) {
    }

    /**
     * List entity mappings.
     */
    public function index(Request $request): JsonResponse
    {
        $query = EntityMapping::query();

        if ($request->has('source_type')) {
            $query->where('source_type', $request->input('source_type'));
        }

        if ($request->has('target_type')) {
            $query->where('target_type', $request->input('target_type'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = $request->input('per_page', 25);
        $mappings = $query->orderByDesc('created_at')->paginate($perPage);

        return $this->paginatedResponse(
            $mappings->map(fn ($mapping) => [
                'id' => $mapping->id,
                'source_type' => $mapping->source_type,
                'target_type' => $mapping->target_type,
                'direction' => $mapping->direction,
                'matching_key' => $mapping->matching_key,
                'version' => $mapping->version,
                'status' => $mapping->status,
                'created_at' => $mapping->created_at->toIso8601String(),
            ]),
            [
                'current_page' => $mappings->currentPage(),
                'per_page' => $mappings->perPage(),
                'total' => $mappings->total(),
            ]
        );
    }

    /**
     * Get mapping details.
     */
    public function show(string $id): JsonResponse
    {
        $mapping = EntityMapping::find($id);

        if (!$mapping) {
            return $this->errorResponse('Mapping not found', 404);
        }

        return $this->successResponse([
            'id' => $mapping->id,
            'source_type' => $mapping->source_type,
            'target_type' => $mapping->target_type,
            'direction' => $mapping->direction,
            'field_mappings' => $mapping->field_mappings,
            'matching_key' => $mapping->matching_key,
            'matching_options' => $mapping->matching_options,
            'version' => $mapping->version,
            'status' => $mapping->status,
            'created_at' => $mapping->created_at->toIso8601String(),
            'updated_at' => $mapping->updated_at->toIso8601String(),
        ]);
    }

    /**
     * Create a new mapping.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'source_type' => 'required|string',
            'target_type' => 'required|string|different:source_type',
            'direction' => 'required|in:pull,push,bidirectional',
            'field_mappings' => 'required|array',
            'field_mappings.*.source_field' => 'required|string',
            'field_mappings.*.target_field' => 'required|string',
            'field_mappings.*.transformer' => 'nullable|string',
            'field_mappings.*.transformer_options' => 'nullable|array',
            'matching_key' => 'required|string',
            'matching_options' => 'nullable|array',
        ]);

        // Check for existing active mapping
        $existing = EntityMapping::where('source_type', $validated['source_type'])
            ->where('target_type', $validated['target_type'])
            ->active()
            ->first();

        if ($existing) {
            return $this->errorResponse(
                'An active mapping already exists for this entity combination. Archive it first.',
                409
            );
        }

        $mapping = new EntityMapping($validated);
        $mapping->status = EntityMapping::STATUS_DRAFT;
        $mapping->save();

        return $this->successResponse([
            'id' => $mapping->id,
            'source_type' => $mapping->source_type,
            'target_type' => $mapping->target_type,
            'status' => $mapping->status,
        ], 'Mapping created successfully', [], 201);
    }

    /**
     * Update a mapping.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $mapping = EntityMapping::find($id);

        if (!$mapping) {
            return $this->errorResponse('Mapping not found', 404);
        }

        // Cannot modify archived mappings
        if ($mapping->status === EntityMapping::STATUS_ARCHIVED) {
            return $this->errorResponse('Cannot modify archived mappings', 400);
        }

        $validated = $request->validate([
            'field_mappings' => 'sometimes|array',
            'matching_key' => 'sometimes|string',
            'matching_options' => 'nullable|array',
            'direction' => 'sometimes|in:pull,push,bidirectional',
        ]);

        // Increment version on update
        $mapping->update($validated);

        return $this->successResponse([
            'id' => $mapping->id,
            'version' => $mapping->version,
            'status' => $mapping->status,
        ], 'Mapping updated successfully');
    }

    /**
     * Activate a draft mapping.
     */
    public function activate(string $id): JsonResponse
    {
        $mapping = EntityMapping::find($id);

        if (!$mapping) {
            return $this->errorResponse('Mapping not found', 404);
        }

        if ($mapping->status !== EntityMapping::STATUS_DRAFT) {
            return $this->errorResponse('Only draft mappings can be activated', 400);
        }

        $mapping->activate();

        return $this->successResponse([
            'id' => $mapping->id,
            'status' => $mapping->status,
        ], 'Mapping activated successfully');
    }

    /**
     * Archive a mapping.
     */
    public function archive(string $id): JsonResponse
    {
        $mapping = EntityMapping::find($id);

        if (!$mapping) {
            return $this->errorResponse('Mapping not found', 404);
        }

        $mapping->status = EntityMapping::STATUS_ARCHIVED;
        $mapping->save();

        return $this->successResponse([
            'id' => $mapping->id,
            'status' => $mapping->status,
        ], 'Mapping archived successfully');
    }

    /**
     * Delete a mapping.
     */
    public function destroy(string $id): JsonResponse
    {
        $mapping = EntityMapping::find($id);

        if (!$mapping) {
            return $this->errorResponse('Mapping not found', 404);
        }

        // Soft delete
        $mapping->delete();

        return $this->successResponse(null, 'Mapping deleted successfully');
    }

    /**
     * Preview transformation.
     */
    public function preview(Request $request, string $id): JsonResponse
    {
        $mapping = EntityMapping::find($id);

        if (!$mapping) {
            return $this->errorResponse('Mapping not found', 404);
        }

        $validated = $request->validate([
            'sample_data' => 'required|array',
            'direction' => 'nullable|in:push,pull',
        ]);

        $direction = $validated['direction'] ?? 'push';

        try {
            $preview = $this->mappingEngine->preview(
                $validated['sample_data'],
                $mapping,
                $direction
            );

            return $this->successResponse($preview);
        } catch (\Exception $e) {
            return $this->errorResponse('Preview failed: ' . $e->getMessage(), 400);
        }
    }

    /**
     * Get available field transformers.
     */
    public function transformers(): JsonResponse
    {
        return $this->successResponse([
            [
                'type' => 'direct',
                'name' => 'Direct Mapping',
                'description' => 'Maps field directly without transformation',
                'options_schema' => null,
            ],
            [
                'type' => 'concat',
                'name' => 'Concatenate',
                'description' => 'Combines multiple fields into one',
                'options_schema' => [
                    'fields' => ['type' => 'array', 'required' => true],
                    'separator' => ['type' => 'string', 'default' => ' '],
                ],
            ],
            [
                'type' => 'split',
                'name' => 'Split',
                'description' => 'Splits a field into multiple target fields',
                'options_schema' => [
                    'delimiter' => ['type' => 'string', 'required' => true],
                    'index' => ['type' => 'integer', 'required' => true],
                ],
            ],
            [
                'type' => 'format',
                'name' => 'Format',
                'description' => 'Formats dates, numbers, or strings',
                'options_schema' => [
                    'format' => ['type' => 'string', 'required' => true],
                    'timezone' => ['type' => 'string', 'nullable' => true],
                ],
            ],
            [
                'type' => 'lookup',
                'name' => 'Value Lookup',
                'description' => 'Maps values using a lookup table',
                'options_schema' => [
                    'values' => ['type' => 'object', 'required' => true],
                    'default' => ['type' => 'string', 'nullable' => true],
                ],
            ],
        ]);
    }
}
