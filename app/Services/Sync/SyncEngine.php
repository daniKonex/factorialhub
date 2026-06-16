<?php

declare(strict_types=1);

namespace App\Services\Sync;

use App\Contracts\Provider\ProviderInterface;
use App\Contracts\Sync\SyncStrategyInterface;
use App\Models\Tenant\EntityMapping;
use App\Models\Tenant\SyncJob;
use App\Models\Tenant\SyncLog;
use App\Services\Audit\AuditService;
use App\Services\Sync\Idempotency\IdempotencyService;
use App\Services\Sync\Mapping\MappingEngine;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sync Engine
 *
 * Orchestrates synchronization operations between providers.
 * Handles job lifecycle, error recovery, and audit logging.
 */
class SyncEngine
{
    public function __construct(
        private IdempotencyService $idempotencyService,
        private MappingEngine $mappingEngine,
        private AuditService $auditService,
    ) {
    }

    /**
     * Execute a sync job.
     *
     * @param bool $dryRun If true, simulates sync without making actual changes
     */
    public function execute(SyncJob $job, ProviderInterface $source, ProviderInterface $target, bool $dryRun = false): SyncResult
    {
        $job->markStarted();

        // Record dry-run mode in job metadata
        if ($dryRun) {
            $meta = $job->metadata ?? [];
            $meta['dry_run'] = true;
            $job->metadata = $meta;
            $job->save();

            Log::info('Starting dry-run sync job', ['job_id' => $job->id]);
        }

        try {
            // Load entity mapping if specified
            $mapping = $job->mapping_id ? EntityMapping::find($job->mapping_id) : null;

            // Get source entities
            $sourceHandler = $source->getEntityHandler($this->getEntityType($job));
            if (!$sourceHandler) {
                throw new Exception("Source provider does not support entity type: {$job->job_type}");
            }

            $entities = $sourceHandler->fetch($job->filters ?? []);
            $job->total_records = count($entities);
            $job->save();

            // Process entities (with dry-run flag)
            $result = $this->processEntities($job, $entities, $source, $target, $mapping, $dryRun);

            // Mark job as completed
            $job->markCompleted();

            // Audit log
            if ($dryRun) {
                $this->auditService->logDryRunCompleted($job, $result);
            } else {
                $this->auditService->logSyncCompleted($job, $result);
            }

            return $result;

        } catch (Exception $e) {
            Log::error('Sync job failed', [
                'job_id' => $job->id,
                'dry_run' => $dryRun,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $job->markFailed($e->getMessage());

            $this->auditService->logSyncFailed($job, $e);

            return SyncResult::failure($e->getMessage(), ['job_id' => $job->id, 'dry_run' => $dryRun]);
        }
    }

    /**
     * Process entities and synchronize to target.
     *
     * @param bool $dryRun If true, simulates operations without making actual changes
     */
    private function processEntities(
        SyncJob $job,
        array $entities,
        ProviderInterface $source,
        ProviderInterface $target,
        ?EntityMapping $mapping,
        bool $dryRun = false
    ): SyncResult {
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $failed = 0;
        $errors = [];

        $targetHandler = $target->getEntityHandler($this->getEntityType($job));
        if (!$targetHandler) {
            throw new Exception("Target provider does not support entity type: {$job->job_type}");
        }

        foreach ($entities as $index => $sourceEntity) {
            try {
                // Generate fingerprint for idempotency
                $fingerprint = $this->idempotencyService->generateFingerprint(
                    $sourceEntity,
                    $job->source_provider,
                    $job->target_provider,
                    $mapping
                );

                // Check if already processed (only in non-dry-run mode)
                if (!$dryRun && $this->idempotencyService->isProcessed($fingerprint)) {
                    $this->logSyncOperation($job, $sourceEntity, 'skip', 'skipped', $fingerprint);
                    $skipped++;
                    continue;
                }

                // Transform entity
                $transformedData = $mapping
                    ? $this->mappingEngine->transform($sourceEntity, $mapping, 'push')
                    : $sourceEntity;

                // Check if entity exists in target
                $matchingKey = $mapping?->matching_key ?? 'id';
                $sourceId = $sourceEntity['id'] ?? $sourceEntity[$matchingKey] ?? null;
                $targetId = $this->findTargetEntity($targetHandler, $transformedData, $matchingKey);

                if ($dryRun) {
                    // Dry-run: simulate operation without actual changes
                    if ($targetId) {
                        $this->logSyncOperation($job, $sourceEntity, 'update', 'dry_run', $fingerprint, $targetId);
                        $updated++;
                    } else {
                        $this->logSyncOperation($job, $sourceEntity, 'create', 'dry_run', $fingerprint, 'DRY-RUN-ID');
                        $created++;
                    }
                } else {
                    // Real execution
                    if ($targetId) {
                        // Update existing
                        $targetHandler->update($targetId, $transformedData);
                        $this->logSyncOperation($job, $sourceEntity, 'update', 'success', $fingerprint, $targetId);
                        $updated++;
                    } else {
                        // Create new
                        $result = $targetHandler->create($transformedData);
                        $targetId = $result['id'] ?? null;
                        $this->logSyncOperation($job, $sourceEntity, 'create', 'success', $fingerprint, $targetId);
                        $created++;
                    }

                    // Mark fingerprint as processed
                    $this->idempotencyService->markProcessed($fingerprint);
                }

                // Update progress
                if ($index % 10 === 0) {
                    $job->updateProgress($index + 1, $created, $updated, $skipped, $failed);
                }

            } catch (Exception $e) {
                Log::error('Entity sync failed', [
                    'job_id' => $job->id,
                    'dry_run' => $dryRun,
                    'entity' => $sourceEntity,
                    'error' => $e->getMessage(),
                ]);

                $this->logSyncOperation($job, $sourceEntity, 'error', 'failed', '', null, $e->getMessage());
                $errors[] = [
                    'entity' => $sourceEntity,
                    'error' => $e->getMessage(),
                ];
                $failed++;
            }
        }

        // Final progress update
        $total = count($entities);
        $job->updateProgress($total, $created, $updated, $skipped, $failed);

        return new SyncResult(
            success: true,
            total: $total,
            created: $created,
            updated: $updated,
            skipped: $skipped,
            failed: $failed,
            errors: $errors,
            metadata: ['job_id' => $job->id, 'dry_run' => $dryRun],
        );
    }

    /**
     * Log a sync operation.
     */
    private function logSyncOperation(
        SyncJob $job,
        array $sourceEntity,
        string $operation,
        string $status,
        string $fingerprint,
        ?string $targetId = null,
        ?string $errorMessage = null
    ): void {
        $log = new SyncLog([
            'sync_job_id' => $job->id,
            'entity_type' => $job->job_type,
            'source_id' => $sourceEntity['id'] ?? 'unknown',
            'target_id' => $targetId,
            'operation' => $operation,
            'status' => $status,
            'fingerprint' => $fingerprint,
            'source_data' => $sourceEntity,
            'transformed_data' => null,
            'target_data' => null,
            'error_message' => $errorMessage,
            'error_details' => null,
            'processed_at' => now(),
        ]);

        $log->save();
    }

    /**
     * Find a target entity by matching criteria.
     */
    private function findTargetEntity($handler, array $data, string $matchingKey): ?string
    {
        // Try to match by the specified key
        if (!empty($data[$matchingKey])) {
            $results = $handler->search([$matchingKey => $data[$matchingKey]]);
            if (!empty($results)) {
                return $results[0]['id'] ?? null;
            }
        }

        return null;
    }

    /**
     * Get the entity type from a job.
     */
    private function getEntityType(SyncJob $job): string
    {
        // Map job types to entity types
        $mapping = [
            'employee_sync' => 'employee',
            'project_sync' => 'project',
            'task_sync' => 'task',
            'time_tracking_sync' => 'time_tracking',
        ];

        return $mapping[$job->job_type] ?? $job->job_type;
    }
}
