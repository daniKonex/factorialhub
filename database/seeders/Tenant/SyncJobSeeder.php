<?php

declare(strict_types=1);

namespace Database\Seeders\Tenant;

use App\Models\Platform\Tenant;
use App\Models\Tenant\SyncJob;
use App\Models\Tenant\SyncLog;
use App\Services\Tenant\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Sync Job Seeder
 *
 * Creates sample sync jobs with various statuses for the demo tenant.
 */
class SyncJobSeeder extends Seeder
{
    public function run(): void
    {
        $demoTenant = Tenant::where('slug', 'demo-tenant')->first();

        if (!$demoTenant) {
            return;
        }

        TenantContext::setTenant($demoTenant);

        // Create completed sync job
        $completedJob = SyncJob::create([
            'job_type' => 'employee_sync',
            'source_provider' => 'odoo',
            'target_provider' => 'factorial',
            'direction' => 'pull',
            'mapping_id' => null,
            'filters' => ['department' => 'Engineering'],
            'status' => SyncJob::STATUS_COMPLETED,
            'total_records' => 25,
            'processed_records' => 25,
            'created_records' => 3,
            'updated_records' => 20,
            'skipped_records' => 2,
            'error_records' => 0,
            'triggered_by' => 'demo_admin',
            'started_at' => now()->subHours(2),
            'completed_at' => now()->subHours(1)->subMinutes(45),
            'metadata' => [
                'dry_run' => false,
                'sync_version' => '1.0',
            ],
        ]);

        $this->createSampleLogs($completedJob, 'success');

        // Create failed sync job
        $failedJob = SyncJob::create([
            'job_type' => 'project_sync',
            'source_provider' => 'factorial',
            'target_provider' => 'odoo',
            'direction' => 'push',
            'status' => SyncJob::STATUS_FAILED,
            'total_records' => 10,
            'processed_records' => 5,
            'error_records' => 5,
            'error_message' => 'Connection timeout to Odoo API',
            'triggered_by' => 'scheduled',
            'started_at' => now()->subDays(1),
            'completed_at' => now()->subDays(1)->subMinutes(30),
            'metadata' => [
                'error_details' => 'Odoo server returned 504 Gateway Timeout',
                'retry_count' => 3,
            ],
        ]);

        $this->createSampleLogs($failedJob, 'error');

        // Create pending sync job (for manual execution demo)
        $pendingJob = SyncJob::create([
            'job_type' => 'time_tracking_sync',
            'source_provider' => 'factorial',
            'target_provider' => 'odoo',
            'direction' => 'bidirectional',
            'status' => SyncJob::STATUS_PENDING,
            'triggered_by' => 'manual',
            'metadata' => [
                'dry_run' => true, // Safe default for demo
                'notes' => 'Demo job for testing manual sync execution',
            ],
        ]);

        // Create running sync job (simulated)
        $runningJob = SyncJob::create([
            'job_type' => 'employee_sync',
            'source_provider' => 'odoo',
            'target_provider' => 'factorial',
            'direction' => 'pull',
            'status' => SyncJob::STATUS_RUNNING,
            'total_records' => 100,
            'processed_records' => 45,
            'triggered_by' => 'api',
            'started_at' => now()->subMinutes(5),
            'metadata' => [
                'batch_size' => 25,
                'current_batch' => 2,
            ],
        ]);

        $this->command->info('Sync jobs seeded for demo tenant:');
        $this->command->info("  - Completed: {$completedJob->id}");
        $this->command->info("  - Failed: {$failedJob->id}");
        $this->command->info("  - Pending: {$pendingJob->id}");
        $this->command->info("  - Running: {$runningJob->id}");

        TenantContext::clear();
    }

    private function createSampleLogs(SyncJob $job, string $status): void
    {
        $operations = $status === 'success'
            ? ['create', 'update', 'skip', 'create', 'update']
            : ['create', 'error', 'error', 'create', 'error'];

        foreach ($operations as $index => $operation) {
            SyncLog::create([
                'job_id' => $job->id,
                'entity_type' => $job->job_type === 'employee_sync' ? 'employee' : 'project',
                'source_id' => (string) ($index + 1),
                'target_id' => $operation === 'create' || $operation === 'update' ? (string) Str::uuid() : null,
                'operation' => $operation,
                'status' => $operation === 'error' ? 'error' : 'success',
                'fingerprint' => hash('sha256', "entity_{$index}_{$job->id}"),
                'mapped_data' => [
                    'name' => "Demo Employee {$index}",
                    'email' => "demo{$index}@example.com",
                ],
                'raw_source_data' => ['id' => $index + 1, 'name' => "Source {$index}"],
                'raw_target_response' => $operation === 'error' ? null : ['id' => Str::uuid(), 'synced' => true],
                'error_message' => $operation === 'error' ? 'API timeout' : null,
                'processed_at' => now()->subMinutes(rand(1, 60)),
            ]);
        }
    }
}
