<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Models\Platform\ProviderConfig;
use App\Models\Tenant\EntityMapping;
use App\Models\Tenant\SyncJob;
use App\Providers\Core\FactorialProvider;
use App\Providers\Core\OdooProvider;
use App\Services\Sync\ManualInitialLoadService;
use App\Services\Sync\SyncEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Sync API Controller
 *
 * Trigger and monitor synchronization jobs.
 */
class SyncController extends BaseApiController
{
    public function __construct(
        private SyncEngine $syncEngine,
        private ManualInitialLoadService $initialLoadService,
    ) {
    }

    /**
     * List sync jobs.
     */
    public function index(Request $request): JsonResponse
    {
        $query = SyncJob::query();

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->has('job_type')) {
            $query->where('job_type', $request->input('job_type'));
        }

        if ($request->has('source_provider')) {
            $query->where('source_provider', $request->input('source_provider'));
        }

        $perPage = $request->input('per_page', 25);
        $jobs = $query->orderByDesc('created_at')->paginate($perPage);

        return $this->paginatedResponse(
            $jobs->map(function ($job) {
                return [
                    'id' => $job->id,
                    'job_type' => $job->job_type,
                    'source_provider' => $job->source_provider,
                    'target_provider' => $job->target_provider,
                    'status' => $job->status,
                    'progress' => [
                        'total' => $job->total_records,
                        'processed' => $job->processed_records,
                        'percentage' => $job->getProgressPercentage(),
                    ],
                    'counts' => [
                        'created' => $job->created_records,
                        'updated' => $job->updated_records,
                        'skipped' => $job->skipped_records,
                        'errors' => $job->error_records,
                    ],
                    'started_at' => $job->started_at?->toIso8601String(),
                    'completed_at' => $job->completed_at?->toIso8601String(),
                    'triggered_by' => $job->triggered_by,
                ];
            }),
            [
                'current_page' => $jobs->currentPage(),
                'per_page' => $jobs->perPage(),
                'total' => $jobs->total(),
                'total_pages' => $jobs->lastPage(),
            ]
        );
    }

    /**
     * Get sync job details.
     */
    public function show(string $id): JsonResponse
    {
        $job = SyncJob::with('logs')->find($id);

        if (!$job) {
            return $this->errorResponse('Sync job not found', 404);
        }

        return $this->successResponse([
            'id' => $job->id,
            'job_type' => $job->job_type,
            'source_provider' => $job->source_provider,
            'target_provider' => $job->target_provider,
            'direction' => $job->direction,
            'status' => $job->status,
            'filters' => $job->filters,
            'progress' => [
                'total' => $job->total_records,
                'processed' => $job->processed_records,
                'percentage' => $job->getProgressPercentage(),
            ],
            'counts' => [
                'created' => $job->created_records,
                'updated' => $job->updated_records,
                'skipped' => $job->skipped_records,
                'errors' => $job->error_records,
            ],
            'error_message' => $job->error_message,
            'triggered_by' => $job->triggered_by,
            'metadata' => $job->metadata,
            'timestamps' => [
                'created_at' => $job->created_at->toIso8601String(),
                'started_at' => $job->started_at?->toIso8601String(),
                'completed_at' => $job->completed_at?->toIso8601String(),
            ],
            'recent_logs' => $job->logs->take(20)->map(fn ($log) => $log->getSummary()),
        ]);
    }

    /**
     * Trigger a sync job.
     */
    public function trigger(Request $request): JsonResponse
    {
        $tenantId = $request->attributes->get('tenant_id');

        $validated = $request->validate([
            'job_type' => 'required|string|in:employee_sync,project_sync,task_sync,time_tracking_sync',
            'source_provider' => 'required|string',
            'target_provider' => 'required|string|different:source_provider',
            'mapping_id' => 'nullable|uuid',
            'direction' => 'required|in:pull,push,bidirectional',
            'filters' => 'nullable|array',
            'dry_run' => 'nullable|boolean',
            'initial_load' => 'nullable|boolean',
        ]);

        $dryRun = $validated['dry_run'] ?? false;
        $isInitialLoad = $validated['initial_load'] ?? false;

        // Validate providers are configured
        $sourceConfig = ProviderConfig::where('tenant_id', $tenantId)
            ->where('provider_type', $validated['source_provider'])
            ->where('status', ProviderConfig::STATUS_ACTIVE)
            ->first();

        $targetConfig = ProviderConfig::where('tenant_id', $tenantId)
            ->where('provider_type', $validated['target_provider'])
            ->where('status', ProviderConfig::STATUS_ACTIVE)
            ->first();

        if (!$sourceConfig) {
            return $this->errorResponse("Source provider '{$validated['source_provider']}' is not configured or active", 400);
        }

        if (!$targetConfig) {
            return $this->errorResponse("Target provider '{$validated['target_provider']}' is not configured or active", 400);
        }

        // Create sync job
        $job = new SyncJob([
            'job_type' => $validated['job_type'],
            'source_provider' => $validated['source_provider'],
            'target_provider' => $validated['target_provider'],
            'mapping_id' => $validated['mapping_id'] ?? null,
            'direction' => $validated['direction'],
            'filters' => $validated['filters'] ?? [],
            'status' => SyncJob::STATUS_PENDING,
            'triggered_by' => $request->user()?->id ?? 'api',
            'metadata' => [
                'dry_run_requested' => $dryRun,
                'initial_load' => $isInitialLoad,
            ],
        ]);

        $job->save();

        // Initialize providers
        $sourceProvider = $this->createProvider($sourceConfig);
        $targetProvider = $this->createProvider($targetConfig);

        try {
            // If initial load requested, use the safe workflow
            if ($isInitialLoad) {
                $workflowResult = $this->initialLoadService->executeWorkflow(
                    $job,
                    $sourceProvider,
                    $targetProvider,
                    approved: false // Always require manual approval for initial load
                );

                return $this->successResponse([
                    'job_id' => $job->id,
                    'status' => 'preview_completed',
                    'dry_run_result' => $workflowResult['preview_result']->toArray(),
                    'awaiting_approval' => true,
                    'approval_url' => '/api/sync/jobs/' . $job->id . '/approve-initial-load',
                    'message' => 'Dry-run preview completed. Review results and approve to execute real sync.',
                ], 'Initial load preview completed');
            }

            // Regular sync (with optional dry-run)
            $result = $this->syncEngine->execute($job, $sourceProvider, $targetProvider, $dryRun);

            return $this->successResponse([
                'job_id' => $job->id,
                'status' => $job->status,
                'dry_run' => $dryRun,
                'result' => $result->toArray(),
            ], $dryRun ? 'Dry-run sync completed' : 'Sync job completed');
        } catch (\Exception $e) {
            Log::error('Sync job failed', ['job_id' => $job->id, 'error' => $e->getMessage()]);

            $job->markFailed($e->getMessage());

            return $this->errorResponse('Sync job failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Approve an initial load after reviewing dry-run results.
     */
    public function approveInitialLoad(Request $request, string $id): JsonResponse
    {
        $job = SyncJob::find($id);

        if (!$job) {
            return $this->errorResponse('Sync job not found', 404);
        }

        // Initialize providers
        $sourceConfig = ProviderConfig::where('tenant_id', $request->attributes->get('tenant_id'))
            ->where('provider_type', $job->source_provider)
            ->where('status', ProviderConfig::STATUS_ACTIVE)
            ->first();

        $targetConfig = ProviderConfig::where('tenant_id', $request->attributes->get('tenant_id'))
            ->where('provider_type', $job->target_provider)
            ->where('status', ProviderConfig::STATUS_ACTIVE)
            ->first();

        if (!$sourceConfig || !$targetConfig) {
            return $this->errorResponse('Provider configurations not found or inactive', 400);
        }

        $sourceProvider = $this->createProvider($sourceConfig);
        $targetProvider = $this->createProvider($targetConfig);

        try {
            $result = $this->initialLoadService->approveInitialLoad(
                $job,
                $request->user()?->id ?? 'api'
            );

            return $this->successResponse([
                'job_id' => $job->id,
                'real_job_id' => $job->metadata['initial_load']['real_job_id'] ?? null,
                'status' => 'approved_and_executed',
                'result' => $result->toArray(),
            ], 'Initial load approved and executed');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Reject an initial load.
     */
    public function rejectInitialLoad(Request $request, string $id): JsonResponse
    {
        $job = SyncJob::find($id);

        if (!$job) {
            return $this->errorResponse('Sync job not found', 404);
        }

        $validated = $request->validate([
            'reason' => 'nullable|string',
        ]);

        try {
            $this->initialLoadService->rejectInitialLoad(
                $job,
                $request->user()?->id ?? 'api',
                $validated['reason'] ?? null
            );

            return $this->successResponse([
                'job_id' => $job->id,
                'status' => 'rejected',
            ], 'Initial load rejected');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get sync job logs.
     */
    public function logs(string $id): JsonResponse
    {
        $job = SyncJob::find($id);

        if (!$job) {
            return $this->errorResponse('Sync job not found', 404);
        }

        $logs = $job->logs()->paginate(100);

        return $this->paginatedResponse(
            $logs->map(fn ($log) => [
                'id' => $log->id,
                'entity_type' => $log->entity_type,
                'source_id' => $log->source_id,
                'target_id' => $log->target_id,
                'operation' => $log->operation,
                'status' => $log->status,
                'fingerprint' => $log->fingerprint,
                'error_message' => $log->error_message,
                'processed_at' => $log->processed_at->toIso8601String(),
            ]),
            [
                'current_page' => $logs->currentPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
                'total_pages' => $logs->lastPage(),
            ]
        );
    }

    /**
     * Cancel a running sync job.
     */
    public function cancel(string $id): JsonResponse
    {
        $job = SyncJob::find($id);

        if (!$job) {
            return $this->errorResponse('Sync job not found', 404);
        }

        if ($job->status !== SyncJob::STATUS_RUNNING) {
            return $this->errorResponse('Can only cancel running jobs', 400);
        }

        $job->status = SyncJob::STATUS_CANCELLED;
        $job->completed_at = now();
        $job->save();

        return $this->successResponse(null, 'Sync job cancelled');
    }

    /**
     * Create a provider instance from configuration.
     */
    private function createProvider(ProviderConfig $config): FactorialProvider|OdooProvider
    {
        $provider = match ($config->provider_type) {
            'factorial' => new FactorialProvider(),
            'odoo' => new OdooProvider(),
            default => throw new \InvalidArgumentException("Unknown provider type: {$config->provider_type}"),
        };

        $provider->configure(
            $config->credentials,
            $config->settings ?? []
        );

        return $provider;
    }
}
