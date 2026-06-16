<?php

namespace Database\Factories\Platform;

use App\Models\Platform\ProviderConfig;
use App\Models\Platform\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Platform\ProviderConfig>
 */
class ProviderConfigFactory extends Factory
{
    protected $model = ProviderConfig::class;

    public function definition(): array
    {
        $providerType = fake()->randomElement(['factorial', 'odoo']);

        $credentials = $providerType === 'factorial'
            ? [
                'api_key' => 'demo-fake-factorial-key-' . Str::random(16),
                'base_url' => 'https://api.factorialhr.com',
            ]
            : [
                'url' => 'https://demo.odoo.local',
                'database' => 'demo_db',
                'username' => 'demo_user',
                'password' => 'demo-fake-password-' . Str::random(16),
            ];

        return [
            'id' => (string) Str::uuid(),
            'tenant_id' => Tenant::factory(),
            'provider_type' => $providerType,
            'provider_name' => fake()->company() . ' ' . ucfirst($providerType),
            'credentials' => $credentials,
            'settings' => [
                'timeout' => 30,
                'retry_attempts' => 3,
                'sync_enabled' => false,
            ],
            'status' => 'active',
            'last_connected_at' => fake()->optional()->dateTime(),
        ];
    }

    public function factorial(): static
    {
        return $this->state(fn (array $attributes) => [
            'provider_type' => 'factorial',
            'credentials' => [
                'api_key' => 'demo-fake-factorial-key-' . Str::random(16),
                'base_url' => 'https://api.factorialhr.com',
            ],
        ]);
    }

    public function odoo(): static
    {
        return $this->state(fn (array $attributes) => [
            'provider_type' => 'odoo',
            'credentials' => [
                'url' => 'https://demo.odoo.local',
                'database' => 'demo_db',
                'username' => 'demo_user',
                'password' => 'demo-fake-password-' . Str::random(16),
            ],
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
