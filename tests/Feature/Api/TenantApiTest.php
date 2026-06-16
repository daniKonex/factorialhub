<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Platform\Tenant;
use App\Models\Platform\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

/**
 * Feature tests for Tenant API endpoints.
 * 
 * Tests the full request/response cycle for tenant management.
 */
class TenantApiTest extends TestCase
{
    use RefreshDatabase;
    use WithFaker;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminUser = User::factory()->create(['role' => 'admin']);
    }

    /** @test */
    public function it_can_list_tenants(): void
    {
        Tenant::factory()->count(3)->create();

        $response = $this->actingAs($this->adminUser)
            ->getJson('/api/admin/tenants');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => ['id', 'name', 'slug', 'status'],
                ],
                'meta',
            ])
            ->assertJsonPath('success', true);
    }

    /** @test */
    public function it_can_create_a_tenant(): void
    {
        $data = [
            'name' => 'Test Tenant',
            'slug' => 'test-tenant',
            'settings' => ['feature_x' => true],
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/admin/tenants', $data);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Test Tenant');

        $this->assertDatabaseHas('tenants', [
            'slug' => 'test-tenant',
            'database_name' => 'factorialhub_tenant_test-tenant',
        ], 'platform');
    }

    /** @test */
    public function it_validates_unique_slug(): void
    {
        Tenant::factory()->create(['slug' => 'existing-tenant']);

        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/admin/tenants', [
                'name' => 'Duplicate',
                'slug' => 'existing-tenant',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    /** @test */
    public function it_can_show_a_tenant(): void
    {
        $tenant = Tenant::factory()->create();

        $response = $this->actingAs($this->adminUser)
            ->getJson("/api/admin/tenants/{$tenant->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $tenant->id)
            ->assertJsonPath('data.slug', $tenant->slug);
    }

    /** @test */
    public function it_returns_404_for_missing_tenant(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->getJson('/api/admin/tenants/non-existent-id');

        $response->assertNotFound()
            ->assertJsonPath('success', false);
    }

    /** @test */
    public function it_can_update_a_tenant(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Original Name']);

        $response = $this->actingAs($this->adminUser)
            ->putJson("/api/admin/tenants/{$tenant->id}", [
                'name' => 'Updated Name',
                'status' => 'inactive',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.status', 'inactive');

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'name' => 'Updated Name',
        ], 'platform');
    }

    /** @test */
    public function it_can_delete_a_tenant(): void
    {
        $tenant = Tenant::factory()->create();

        $response = $this->actingAs($this->adminUser)
            ->deleteJson("/api/admin/tenants/{$tenant->id}");

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('tenants', [
            'id' => $tenant->id,
        ], 'platform');
    }

    /** @test */
    public function it_can_regenerate_api_key(): void
    {
        $tenant = Tenant::factory()->create();
        $oldKey = $tenant->api_key;

        $response = $this->actingAs($this->adminUser)
            ->postJson("/api/admin/tenants/{$tenant->id}/regenerate-api-key");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['api_key']]);

        $tenant->refresh();
        $this->assertNotEquals($oldKey, $tenant->api_key);
        $this->assertStringStartsWith('fh_', $tenant->api_key);
    }

    /** @test */
    public function it_filters_tenants_by_status(): void
    {
        Tenant::factory()->create(['status' => 'active', 'name' => 'Active Tenant']);
        Tenant::factory()->create(['status' => 'inactive', 'name' => 'Inactive Tenant']);

        $response = $this->actingAs($this->adminUser)
            ->getJson('/api/admin/tenants?status=active');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Active Tenant');
    }

    /** @test */
    public function it_searches_tenants_by_name(): void
    {
        Tenant::factory()->create(['name' => 'Acme Corporation']);
        Tenant::factory()->create(['name' => 'Beta Industries']);

        $response = $this->actingAs($this->adminUser)
            ->getJson('/api/admin/tenants?q=acme');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Acme Corporation');
    }
}
