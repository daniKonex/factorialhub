<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Models\Tenant\AuditLog;
use App\Services\Audit\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Audit API Controller
 *
 * Query and export audit logs.
 */
class AuditController extends BaseApiController
{
    public function __construct(
        private AuditService $auditService,
    ) {
    }

    /**
     * List audit logs.
     */
    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::query();

        if ($request->has('entity_type')) {
            $query->where('entity_type', $request->input('entity_type'));
        }

        if ($request->has('entity_id')) {
            $query->where('entity_id', $request->input('entity_id'));
        }

        if ($request->has('event_type')) {
            $query->where('event_type', $request->input('event_type'));
        }

        if ($request->has('actor_id')) {
            $query->where('actor_id', $request->input('actor_id'));
        }

        if ($request->has('date_from')) {
            $query->where('created_at', '>=', $request->input('date_from'));
        }

        if ($request->has('date_to')) {
            $query->where('created_at', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 50);
        $logs = $query->orderByDesc('created_at')->paginate($perPage);

        return $this->paginatedResponse(
            $logs->map(fn ($log) => [
                'id' => $log->id,
                'event_type' => $log->event_type,
                'entity_type' => $log->entity_type,
                'entity_id' => $log->entity_id,
                'actor_type' => $log->actor_type,
                'actor_id' => $log->actor_id,
                'action' => $log->action,
                'created_at' => $log->created_at->toIso8601String(),
            ]),
            [
                'current_page' => $logs->currentPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ]
        );
    }

    /**
     * Get audit log details.
     */
    public function show(string $id): JsonResponse
    {
        $log = AuditLog::find($id);

        if (!$log) {
            return $this->errorResponse('Audit log not found', 404);
        }

        return $this->successResponse([
            'id' => $log->id,
            'event_type' => $log->event_type,
            'entity_type' => $log->entity_type,
            'entity_id' => $log->entity_id,
            'actor_type' => $log->actor_type,
            'actor_id' => $log->actor_id,
            'action' => $log->action,
            'payload' => $log->payload,
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'correlation_id' => $log->correlation_id,
            'created_at' => $log->created_at->toIso8601String(),
        ]);
    }

    /**
     * Get audit logs for a specific entity.
     */
    public function byEntity(Request $request, string $entityType, string $entityId): JsonResponse
    {
        $query = AuditLog::where('entity_type', $entityType)
            ->where('entity_id', $entityId);

        $perPage = $request->input('per_page', 50);
        $logs = $query->orderByDesc('created_at')->paginate($perPage);

        return $this->paginatedResponse(
            $logs->map(fn ($log) => [
                'id' => $log->id,
                'event_type' => $log->event_type,
                'actor_type' => $log->actor_type,
                'actor_id' => $log->actor_id,
                'action' => $log->action,
                'created_at' => $log->created_at->toIso8601String(),
            ]),
            [
                'current_page' => $logs->currentPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ]
        );
    }

    /**
     * Get available event types.
     */
    public function eventTypes(): JsonResponse
    {
        return $this->successResponse([
            ['value' => AuditLog::EVENT_ENTITY_CREATED, 'label' => 'Entity Created'],
            ['value' => AuditLog::EVENT_ENTITY_UPDATED, 'label' => 'Entity Updated'],
            ['value' => AuditLog::EVENT_ENTITY_DELETED, 'label' => 'Entity Deleted'],
            ['value' => AuditLog::EVENT_SYNC_STARTED, 'label' => 'Sync Started'],
            ['value' => AuditLog::EVENT_SYNC_COMPLETED, 'label' => 'Sync Completed'],
            ['value' => AuditLog::EVENT_AUTH_LOGIN, 'label' => 'Login'],
            ['value' => AuditLog::EVENT_AUTH_LOGOUT, 'label' => 'Logout'],
        ]);
    }

    /**
     * Export audit logs.
     */
    public function export(Request $request): JsonResponse
    {
        $filters = $request->only([
            'entity_type', 'entity_id', 'event_type', 'actor_id', 'date_from', 'date_to',
        ]);

        $logs = $this->auditService->query($filters, 10000);

        return $this->successResponse([
            'exported_at' => now()->toIso8601String(),
            'filters' => $filters,
            'count' => count($logs),
            'data' => $logs,
        ]);
    }
}
