<?php

declare(strict_types=1);

namespace Database\Seeders\Tenant;

use App\Models\Platform\Tenant;
use App\Models\Tenant\CircuitBreaker;
use App\Services\Tenant\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Circuit Breaker Seeder
 *
 * Creates sample circuit breaker states for demo scenarios.
 */
class CircuitBreakerSeeder extends Seeder
{
    public function run(): void
    {
        $demoTenant = Tenant::where('slug', 'demo-tenant')->first();

        if (!$demoTenant) {
            return;
        }

        TenantContext::setTenant($demoTenant);

        // Healthy provider
        CircuitBreaker::firstOrCreate(
            ['provider_type' => 'factorial'],
            [
                'state' => CircuitBreaker::STATE_CLOSED,
                'failure_count' => 0,
                'success_count' => 150,
                'last_failure_at' => null,
                'last_success_at' => now()->subMinutes(5),
                'settings' => [
                    'failure_threshold' => 5,
                    'recovery_timeout' => 60,
                    'half_open_max_calls' => 3,
                ],
            ]
        );

        // Provider with recent failures (still closed but approaching threshold)
        CircuitBreaker::firstOrCreate(
            ['provider_type' => 'odoo'],
            [
                'state' => CircuitBreaker::STATE_CLOSED,
                'failure_count' => 3,
                'success_count' => 45,
                'last_failure_at' => now()->subHours(2),
                'last_success_at' => now()->subHours(1),
                'settings' => [
                    'failure_threshold' => 5,
                    'recovery_timeout' => 60,
                    'half_open_max_calls' => 3,
                ],
            ]
        );

        // Simulated open circuit (for demo purposes)
        CircuitBreaker::firstOrCreate(
            ['provider_type' => 'demo_failing_provider'],
            [
                'state' => CircuitBreaker::STATE_OPEN,
                'failure_count' => 7,
                'success_count' => 12,
                'last_failure_at' => now()->subMinutes(30),
                'last_success_at' => now()->subHours(3),
                'settings' => [
                    'failure_threshold' => 5,
                    'recovery_timeout' => 60,
                    'half_open_max_calls' => 3,
                ],
            ]
        );

        $this->command->info('Circuit breakers seeded for demo tenant:');
        $this->command->info('  - Factorial: CLOSED (healthy)');
        $this->command->info('  - Odoo: CLOSED (3/5 failures)');
        $this->command->info('  - Demo Failing: OPEN (circuit tripped)');

        TenantContext::clear();
    }
}
