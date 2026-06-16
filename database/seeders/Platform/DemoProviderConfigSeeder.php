<?php

declare(strict_types=1);

namespace Database\Seeders\Platform;

use App\Models\Platform\ProviderConfig;
use App\Models\Platform\Tenant;
use Illuminate\Database\Seeder;

/**
 * Demo Provider Configuration Seeder
 *
 * Creates placeholder provider configurations.
 * Uses fake API keys - real credentials must be configured manually.
 */
class DemoProviderConfigSeeder extends Seeder
{
    /**
     * Fake credentials for demo purposes only.
     * These are placeholders - real credentials must be configured manually.
     */
    private array $demoCredentials = [
        'factorial' => [
            'api_key' => 'demo-fake-factorial-api-key-placeholder',
            'base_url' => 'https://api.factorialhr.com',
        ],
        'odoo' => [
            'url' => 'https://demo.odoo.local',
            'database' => 'demo_odoo_db',
            'username' => 'demo_user',
            'password' => 'demo-fake-odoo-password-placeholder',
        ],
    ];

    public function run(): void
    {
        $tenant = Tenant::where('slug', 'demo-tenant')->first();

        if (!$tenant) {
            $this->command->error('Demo tenant not found. Run DemoTenantSeeder first.');
            return;
        }

        // Create Factorial provider config
        ProviderConfig::firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'provider_type' => ProviderConfig::PROVIDER_FACTORIAL,
            ],
            [
                'provider_name' => 'Factorial HR Demo',
                'credentials' => $this->demoCredentials['factorial'],
                'settings' => [
                    'timeout' => 30,
                    'retry_attempts' => 3,
                    'sync_enabled' => false, // Disabled by default for safety
                ],
                'status' => ProviderConfig::STATUS_INACTIVE, // Inactive until real credentials added
            ]
        );

        // Create Odoo provider config
        ProviderConfig::firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'provider_type' => ProviderConfig::PROVIDER_ODOO,
            ],
            [
                'provider_name' => 'Odoo ERP Demo',
                'credentials' => $this->demoCredentials['odoo'],
                'settings' => [
                    'timeout' => 60,
                    'retry_attempts' => 3,
                    'sync_enabled' => false,
                    'use_json_rpc' => true,
                ],
                'status' => ProviderConfig::STATUS_INACTIVE,
            ]
        );

        $this->command->info('Demo provider configurations created:');
        $this->command->info('  - Factorial HR (INACTIVE - needs real credentials)');
        $this->command->info('  - Odoo ERP (INACTIVE - needs real credentials)');
        $this->command->warn('IMPORTANT: Update credentials via API before activating providers!');
    }
}
