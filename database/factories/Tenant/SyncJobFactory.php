<?php

namespace Database\Factories\Tenant;

use App\Models\Tenant\SyncJob;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tenant\SyncJob>
 */
class SyncJobFactory extends Factory
{
    protected $model = SyncJob::class;

    public function definition(): array
    {
        $jobTypes = ['employee_sync', 'project_sync', 'task_sync', 'time_tracking_sync'];
        $providers = ['factorial', 'odoo'];
        $directions = ['pull', 'push', 'bidirectional'];
        $statuses = ['pending', 'running', 'completed', 'failed', 'cancelled'];

        $jobType = fake()->randomElement($jobTypes);
        $sourceProvider = fake()->randomElement($providers);
        $targetProvider = fake()->randomElement(array_diff($providers, [$sourceProvider]));

        return [
            'id' => (string) Str::uuid(),
            'job_type' => $jobType,
            'source_provider' => $sourceProvider,
            'target_provider' => $targetProvider ?: 'factorial',
            'direction' => fake()->randomElement($directions),
            'mapping_id' => null,
            'filters' => [],
            'status' => fake()->randomElement($statuses),
            'total_records' => fake()->numberBetween(0, 1000),
            'processed_records' => fake()->numberBetween(0, 1000),
            'created_records' => fake()->numberBetween(0, 100),
            'updated_records' => fake()->numberBetween(0, 100),
            'skipped_records' => fake()->numberBetween(0, 50),
            'error_records' => fake()->numberBetween(0, 10),
            'error_message' => null,
            'triggered_by' => fake()->randomElement(['api', 'schedule', 'manual', 'admin@konex.local']),
            'started_at' => fake()->optional()->dateTime(),
            'completed_at' => fake()->optional()->dateTime(),
            'metadata' => [],
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'started_at' => null,
            'completed_at' => null,
        ]);
    }

    public function running(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'running',
            'started_at' => now(),
            'completed_at' => null,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'started_at' => now()->subMinutes(30),
            'completed_at' => now(),
            'error_records' => 0,
            'error_message' => null,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'failed',
            'started_at' => now()->subMinutes(30),
            'completed_at' => now(),
            'error_records' => fake()->numberBetween(1, 10),
            'error_message' => fake()->sentence(),
        ]);
    }
}
