<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Creates demo data for local development and testing.
     * DO NOT run in production without reviewing data.
     */
    public function run(): void
    {
        $this->call([
            // Platform seeders
            Platform\DemoTenantSeeder::class,
            Platform\DemoUserSeeder::class,
            Platform\DemoProviderConfigSeeder::class,

            // Tenant seeders (run within demo tenant context)
            Tenant\EntityMappingSeeder::class,
            Tenant\SyncJobSeeder::class,
            Tenant\CircuitBreakerSeeder::class,
            Tenant\AuditLogSeeder::class,
        ]);
    }
}
