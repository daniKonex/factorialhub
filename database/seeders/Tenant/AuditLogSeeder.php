<?php

declare(strict_types=1);

namespace Database\Seeders\Tenant;

use App\Models\Platform\Tenant;
use App\Models\Tenant\AuditLog;
use App\Services\Tenant\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Audit Log Seeder
 *
 * Creates sample audit logs for demo tenant.
 */
class AuditLogSeeder extends Seeder
{
    public function run(): void
    {
        $demoTenant = Tenant::where('slug', 'demo-tenant')->first();

        if (!$demoTenant) {
            return;
        }

        TenantContext::setTenant($demoTenant);

        $logs = [
            [
                'event_type' => AuditLog::EVENT_AUTH_LOGIN,
                'entity_type' => 'user',
                'entity_id' => 'demo-user-1',
                'actor_type' => 'user',
                'actor_id' => 'demo-user-1',
                'action' => 'login',
                'payload' => [
                    'ip_address' => '192.168.1.100',
                    'user_agent' => 'Mozilla/5.0 (Demo Browser)',
                ],
                'ip_address' => '192.168.1.100',
                'user_agent' => 'Mozilla/5.0 (Demo Browser)',
            ],
            [
                'event_type' => AuditLog::EVENT_SYNC_STARTED,
                'entity_type' => 'sync_job',
                'entity_id' => 'job-demo-1',
                'actor_type' => 'api_key',
                'actor_id' => $demoTenant->api_key ?? 'demo-api-key',
                'action' => 'sync_start',
                'payload' => [
                    'job_type' => 'employee_sync',
                    'source' => 'odoo',
                    'target' => 'factorial',
                    'dry_run' => true,
                ],
            ],
            [
                'event_type' => AuditLog::EVENT_SYNC_COMPLETED,
                'entity_type' => 'sync_job',
                'entity_id' => 'job-demo-1',
                'actor_type' => 'system',
                'actor_id' => 'sync-engine',
                'action' => 'sync_complete',
                'payload' => [
                    'total_processed' => 25,
                    'created' => 3,
                    'updated' => 20,
                    'skipped' => 2,
                    'errors' => 0,
                ],
            ],
            [
                'event_type' => AuditLog::EVENT_ENTITY_CREATED,
                'entity_type' => 'provider_config',
                'entity_id' => 'provider-demo-factorial',
                'actor_type' => 'user',
                'actor_id' => 'admin@demo.local',
                'action' => 'create',
                'payload' => [
                    'provider_type' => 'factorial',
                    'provider_name' => 'Factorial HR Demo',
                    'status' => 'inactive',
                ],
            ],
            [
                'event_type' => AuditLog::EVENT_ENTITY_UPDATED,
                'entity_type' => 'entity_mapping',
                'entity_id' => 'mapping-demo-1',
                'actor_type' => 'user',
                'actor_id' => 'admin@demo.local',
                'action' => 'update',
                'payload' => [
                    'before' => ['status' => 'draft'],
                    'after' => ['status' => 'active'],
                    'fields_changed' => ['status'],
                ],
            ],
        ];

        foreach ($logs as $logData) {
            AuditLog::create(array_merge($logData, [
                'correlation_id' => 'demo-correlation-' . rand(1000, 9999),
            ]));
        }

        $this->command->info('Audit logs seeded for demo tenant:');
        $this->command->info('  - Auth login event');
        $this->command->info('  - Sync started/completed events');
        $this->command->info('  - Provider config created');
        $this->command->info('  - Entity mapping updated');

        TenantContext::clear();
    }
}
