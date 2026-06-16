<?php

declare(strict_types=1);

namespace App\Services\Sync;

use App\Contracts\Provider\ProviderInterface;
use App\Models\Platform\ProviderConfig;
use App\Models\Tenant\SyncJob;
use App\Services\Audit\AuditService;
use Exception;
use Illuminate\Support\Facades\Log;

/**
 * Manual Initial Load Service
 *
 * Provides a safe, manual workflow for initial data migration between systems.
 * Ensures dry-run preview before any real data changes.
 */
class ManualInitialLoadService
{
    public function __construct(
        private SyncEngine $syncEngine,
        private AuditService $auditService,
    ) {
    }

    /**
     * Execute the initial load workflow with dry-run safety.
     *
     * Step 1: Validate configuration
     * Step 2: Preview data (dry-run)
     * Step 3: Manual approval (human decision point)
     * Step 4: Execute real sync
     *
     * @return array{preview_result: SyncResult, approved: bool, final_result: ?SyncResult}
     */
    public function executeWorkflow(
        SyncJob $job,
        ProviderInterface $source,
        ProviderInterface $target,
        bool $approved = false
    ): array {
        // Step 1: Validate
        $validation = $this->validateInitialLoad($job, $source, $target);
        if (!$validation['valid']) {
            return [
                'preview_result' => SyncResult::failure($validation['error']),
                'approved' => false,
                'final_result' => null,
            ];
        }

        // Step 2: Always run dry-run first (safety)
        Log::info('Starting initial load dry-run preview', ['job_id' => $job->id]);
        $previewResult = $this->syncEngine->execute($job, $source, $target, dryRun: true);

        // Update job with preview results
        $job->refresh();
        $meta = $job->metadata ?? [];
        $meta['initial_load'] = [
            'preview_completed' => true,
            'preview_timestamp' => now()->toIso8601String(),
            'preview_stats' => $previewResult->toArray(),
            'awaiting_approval' => !$approved,
        ];
        $job->metadata = $meta;
        $job->save();

        // If not approved, stop here and return preview
        if (!$approved) {
            $this->auditService->logEntityUpdated(
                'sync_job',
                $job->id,
                [],
                ['status' => 'awaiting_initial_load_approval'],
                $job->triggered_by
            );

            return [
                'preview_result' => $previewResult,
                'approved' => false,
                'final_result' => null,
                'message' => 'Dry-run complete. Review the preview results and approve to execute real sync.',
                'next_step' => 'POST /api/sync/jobs/' . $job->id . '/approve-initial-load',
            ];
        }

        // Step 4: Execute real sync (only if approved)
        Log::info('Executing approved initial load', ['job_id' => $job->id]);

        // Create a new job for the real execution to keep preview separate
        $realJob = $this->createRealExecutionJob($job);
        $finalResult = $this->syncEngine->execute($realJob, $source, $target, dryRun: false);

        // Update original job with final results
        $meta = $job->metadata ?? [];
        $meta['initial_load']['real_job_id'] = $realJob->id;
        $meta['initial_load']['final_execution_completed'] = true;
        $job->metadata = $meta;
        $job->save();

        return [
            'preview_result' => $previewResult,
            'approved' => true,
            'final_result' => $finalResult,
            'real_job_id' => $realJob->id,
        ];
    }

    /**
     * Approve a pending initial load after reviewing dry-run results.
     */
    public function approveInitialLoad(SyncJob $job, string $approvedBy): SyncResult
    {
        $meta = $job->metadata ?? [];

        if (empty($meta['initial_load']['preview_completed'])) {
            throw new Exception('Cannot approve initial load: dry-run preview not completed');
        }

        if (!empty($meta['initial_load']['final_execution_completed'])) {
            throw new Exception('Initial load already executed');
        }

        // Log approval
        $this->auditService->logEntityUpdated(
            'sync_job',
            $job->id,
            ['approval_status' => 'pending'],
            [
                'approval_status' => 'approved',
                'approved_by' => $approvedBy,
                'approved_at' => now()->toIso8601String(),
            ],
            $approvedBy
        );

        // Re-execute with approval
        $configs = $this->resolveProviders($job);
        return $this->executeWorkflow($job, $configs['source'], $configs['target'], approved: true)['final_result'];
    }

    /**
     * Reject a pending initial load.
     */
    public function rejectInitialLoad(SyncJob $job, string $rejectedBy, ?string $reason = null): void
    {
        $meta = $job->metadata ?? [];

        if (empty($meta['initial_load']['preview_completed'])) {
            throw new Exception('Cannot reject initial load: dry-run preview not completed');
        }

        $meta['initial_load']['approval_status'] = 'rejected';
        $meta['initial_load']['rejected_by'] = $rejectedBy;
        $meta['initial_load']['rejected_at'] = now()->toIso8601String();
        $meta['initial_load']['rejection_reason'] = $reason;
        $job->metadata = $meta;
        $job->status = SyncJob::STATUS_CANCELLED;
        $job->save();

        $this->auditService->logEntityUpdated(
            'sync_job',
            $job->id,
            ['approval_status' => 'pending'],
            [
                'approval_status' => 'rejected',
                'rejected_by' => $rejectedBy,
                'reason' => $reason,
            ],
            $rejectedBy
        );
    }

    /**
     * Get initial load status and preview results.
     */
    public function getInitialLoadStatus(SyncJob $job): array
    {
        $meta = $job->metadata ?? [];
        $initialLoad = $meta['initial_load'] ?? [];

        return [
            'job_id' => $job->id,
            'status' => $initialLoad['final_execution_completed'] ?? false
                ? 'completed'
                : ($initialLoad['preview_completed'] ?? false ? 'awaiting_approval' : 'not_started'),
            'preview_completed' => $initialLoad['preview_completed'] ?? false,
            'preview_stats' => $initialLoad['preview_stats'] ?? null,
            'awaiting_approval' => ($initialLoad['preview_completed'] ?? false) && !($initialLoad['final_execution_completed'] ?? false),
            'approval_status' => $initialLoad['approval_status'] ?? 'pending',
            'real_job_id' => $initialLoad['real_job_id'] ?? null,
        ];
    }

    /**
     * Validate initial load prerequisites.
     */
    private function validateInitialLoad(SyncJob $job, ProviderInterface $source, ProviderInterface $target): array
    {
        // Check providers are connected
        $sourceTest = $source->testConnection();
        if (!$sourceTest->isSuccess()) {
            return [
                'valid' => false,
                'error' => 'Source provider connection failed: ' . $sourceTest->getMessage(),
            ];
        }

        $targetTest = $target->testConnection();
        if (!$targetTest->isSuccess()) {
            return [
                'valid' => false,
                'error' => 'Target provider connection failed: ' . $targetTest->getMessage(),
            ];
        }

        // Check job is suitable for initial load
        if ($job->status !== SyncJob::STATUS_PENDING) {
            return [
                'valid' => false,
                'error' => 'Job must be in pending status for initial load',
            ];
        }

        return ['valid' => true];
    }

    /**
     * Create a new job for real execution, copying from preview job.
     */
    private function createRealExecutionJob(SyncJob $previewJob): SyncJob
    {
        $realJob = new SyncJob([
            'job_type' => $previewJob->job_type,
            'source_provider' => $previewJob->source_provider,
            'target_provider' => $previewJob->target_provider,
            'mapping_id' => $previewJob->mapping_id,
            'direction' => $previewJob->direction,
            'filters' => $previewJob->filters,
            'status' => SyncJob::STATUS_PENDING,
            'triggered_by' => $previewJob->triggered_by,
            'metadata' => [
                'parent_preview_job_id' => $previewJob->id,
                'is_real_execution' => true,
            ],
        ]);

        $realJob->save();

        return $realJob;
    }

    /**
     * Resolve provider instances from job configuration.
     */
    private function resolveProviders(SyncJob $job): array
    {
        // This would be implemented based on your provider factory
        // For now, return placeholder that should be passed in directly
        throw new Exception('Provider resolution not implemented - pass providers directly to executeWorkflow()');
    }
}
