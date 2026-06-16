<?php

namespace Database\Factories\Platform;

use App\Models\Platform\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Platform\Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        $name = fake()->company();
        $slug = Str::slug($name) . '-' . fake()->unique()->randomNumber(4);

        return [
            'id' => (string) Str::uuid(),
            'name' => $name,
            'slug' => $slug,
            'database_name' => 'factorialhub_tenant_' . $slug,
            'status' => 'active',
            'settings' => [
                'sync' => [
                    'auto_sync_enabled' => false,
                    'default_sync_interval' => 'daily',
                    'dry_run_mode' => true,
                ],
            ],
            'api_key' => 'fh_' . Str::random(32),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
