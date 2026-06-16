<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\Tenant\AuditLog;
use App\Models\Tenant\SyncJob;
use App\Services\Sync\SyncResult;
use Exception;
use Illuminate\Support\Facades\Request;

/**
 * Audit Service
 *
 * Handles creation of audit logs for all significant operations.
 * Provides a clean interface for recording audit events.
 */
class AuditService
{
    /**
     * Log an entity creation.
     */
    public function logEntityCreated(string $entityType, string $entityId, array $data, string $actorId = 'system'): AuditLog
    {
        return $this->createLog([
            'event_type' => AuditLog::EVENT_ENTITY_CREATED,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'actor_type' => $this->resolveActorType($actorId),
            'actor_id' => $actorId,
            'action' => AuditLog::ACTION_CREATE,
            'payload' => [
                'after' => $data,
            ],
        ]);
    }

    /**
     * Log an entity update.
     */
    public function logEntityUpdated(string $entityType, string $entityId, array $before, array $after, string $actorId = 'system'): AuditLog
    {
        return $this->createLog([
            'event_type' => AuditLog::EVENT_ENTITY_UPDATED,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'actor_type' => $this->resolveActorType($actorId),
            'actor_id' => $actorId,
            'action' => AuditLog::ACTION_UPDATE,
            'payload' => [
                'before' => $before,
                'after' => $after,
            ],
        ]);
    }

    /**
     * Log an entity deletion.
     */
    public function logEntityDeleted(string $entityType, string $entityId, array $data, string $actorId = 'system'): AuditLog
    {
        return $this->createLog([
            'event_type' => AuditLog::EVENT_ENTITY_DELETED,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'actor_type' => $this->resolveActorType($actorId),
            'actor_id' => $actorId,
            'action' => AuditLog::ACTION_DELETE,
            'payload' => [
                'before' => $data,
            ],
        ]);
    }

    /**
     * Log a sync job completion.
     */
    public function logSyncCompleted(SyncJob $job, SyncResult $result): AuditLog
    {
        return $this->createLog([
            'event_type' => AuditLog::EVENT_SYNC_COMPLETED,
            'entity_type' => 'sync_job',
            'entity_id' => $job->id,
            'actor_type' => $this->resolveActorType($job->triggered_by),
            'actor_id' => $job->triggered_by,
            'action' => AuditLog::ACTION_SYNC,
            'payload' => [
                'job_type' => $job->job_type,
                'source_provider' => $job->source_provider,
                'target_provider' => $job->target_provider,
                'result' => $result->toArray(),
            ],
        ]);
    }

    /**
     * Log a sync job failure.
     */
    public function logSyncFailed(SyncJob $job, Exception $error): AuditLog
    {
        return $this->createLog([
            'event_type' => AuditLog::EVENT_SYNC_COMPLETED, // Still completed, just failed
            'entity_type' => 'sync_job',
            'entity_id' => $job->id,
            'actor_type' => $this->resolveActorType($job->triggered_by),
            'actor_id' => $job->triggered_by,
            'action' => AuditLog::ACTION_SYNC,
            'payload' => [
                'job_type' => $job->job_type,
                'source_provider' => $job->source_provider,
                'target_provider' => $job->target_provider,
                'error' => $error->getMessage(),
                'error_trace' => $error->getTraceAsString(),
            ],
        ]);
    }

    /**
     * Log a dry-run sync job completion.
     */
    public function logDryRunCompleted(SyncJob $job, SyncResult $result): AuditLog
    {
        return $this->createLog([
            'event_type' => AuditLog::EVENT_SYNC_COMPLETED,
            'entity_type' => 'sync_job',
            'entity_id' => $job->id,
            'actor_type' => $this->resolveActorType($job->triggered_by),
            'actor_id' => $job->triggered_by,
            'action' => AuditLog::ACTION_SYNC,
            'payload' => [
                'job_type' => $job->job_type,
                'source_provider' => $job->source_provider,
                'target_provider' => $job->target_provider,
                'dry_run' => true,
                'result' => $result->toArray(),
                'note' => 'This was a dry-run execution. No actual changes were made.',
            ],
        ]);
    }

    /**
     * Log user authentication.
     */
    public function logAuthLogin(string $userId, bool $success = true, ?string $failureReason = null): AuditLog
    {
        return $this->createLog([
            'event_type' => AuditLog::EVENT_AUTH_LOGIN,
            'entity_type' => 'user',
            'entity_id' => $userId,
            'actor_type' => AuditLog::ACTOR_USER,
            'actor_id' => $userId,
            'action' => AuditLog::ACTION_LOGIN,
            'payload' => [
                'success' => $success,
                'failure_reason' => $failureReason,
            ],
        ]);
    }

    /**
     * Log user logout.
     */
    public function logAuthLogout(string $userId): AuditLog
    {
        return $this->createLog([
            'event_type' => AuditLog::EVENT_AUTH_LOGOUT,
            'entity_type' => 'user',
            'entity_id' => $userId,
            'actor_type' => AuditLog::ACTOR_USER,
            'actor_id' => $userId,
            'action' => AuditLog::ACTION_LOGOUT,
            'payload' => [],
        ]);
    }

    /**
     * Query audit logs.
     */
    public function query(array $filters = [], int $limit = 100): array
    {
        $query = AuditLog::query();

        if (!empty($filters['entity_type'])) {
            $query->where('entity_type', $filters['entity_type']);
        }

        if (!empty($filters['entity_id'])) {
            $query->where('entity_id', $filters['entity_id']);
        }

        if (!empty($filters['actor_id'])) {
            $query->where('actor_id', $filters['actor_id']);
        }

        if (!empty($filters['event_type'])) {
            $query->where('event_type', $filters['event_type']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        return $query->orderByDesc('created_at')->limit($limit)->get()->toArray();
    }

    /**
     * Create an audit log entry.
     */
    private function createLog(array $data): AuditLog
    {
        $log = new AuditLog(array_merge($data, [
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'correlation_id' => $this->getCorrelationId(),
            'created_at' => now(),
        ]));

        $log->save();

        return $log;
    }

    /**
     * Resolve actor type from actor ID.
     */
    private function resolveActorType(string $actorId): string
    {
        if ($actorId === 'system' || $actorId === 'schedule') {
            return AuditLog::ACTOR_SYSTEM;
        }

        if (str_starts_with($actorId, 'fh_')) {
            return AuditLog::ACTOR_API_KEY;
        }

        if (str_starts_with($actorId, 'sync_')) {
            return AuditLog::ACTOR_SYNC_JOB;
        }

        return AuditLog::ACTOR_USER;
    }

    /**
     * Get or generate correlation ID for request tracing.
     */
    private function getCorrelationId(): string
    {
        $headerId = Request::header('X-Correlation-ID');
        if ($headerId) {
            return $headerId;
        }

        return uniqid('corr_', true);
    }
}
