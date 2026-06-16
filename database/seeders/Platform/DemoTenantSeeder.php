<?php

declare(strict_types=1);

namespace Database\Seeders\Platform;

use App\Models\Platform\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo Tenant Seeder
 *
 * Creates a demo tenant for local development and testing.
 * Uses placeholder data only - no real credentials.
 */
class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        // Create demo tenant
        $tenant = Tenant::firstOrCreate(
            ['slug' => 'demo-tenant'],
            [
                'id' => (string) Str::uuid(),
                'name' => 'Demo Corporation',
                'slug' => 'demo-tenant',
                'database_name' => 'factorialhub_tenant_demo',
                'status' => Tenant::STATUS_ACTIVE,
                'settings' => [
                    'sync' => [
                        'auto_sync_enabled' => false, // Disabled for demo
                        'default_sync_interval' => 'daily',
                        'dry_run_mode' => true, // Safe default
                    ],
                    'notifications' => [
                        'email_on_sync_failure' => true,
                        'email_on_sync_success' => false,
                    ],
                    'features' => [
                        'employee_sync' => true,
                        'project_sync' => true,
                        'time_tracking_sync' => true,
                    ],
                ],
            ]
        );

        // Generate API key for demo tenant
        if (empty($tenant->api_key)) {
            $tenant->generateApiKey();
        }

        $this->command->info("Demo tenant created: {$tenant->name}");
        $this->command->info("  ID: {$tenant->id}");
        $this->command->info("  API Key: {$tenant->api_key}");
        $this->command->info("  Database: {$tenant->database_name}");
    }
}
