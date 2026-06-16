<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Platform\ProviderConfig;
use App\Models\Platform\Tenant;
use App\Models\Platform\User;
use App\Models\Tenant\SyncJob;
use App\Services\Tenant\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for Sync API endpoints.
 */
class SyncApiTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $user;
    private ProviderConfig $factorialConfig;
    private ProviderConfig $odooConfig;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create(['status' => 'active']);
        $this->user = User::factory()->create();

        // Create provider configs with fake credentials
        $this->factorialConfig = ProviderConfig::factory()->create([
            'tenant_id' => $this->tenant->id,
            'provider_type' => 'factorial',
            'provider_name' => 'Factorial Test',
            'status' => 'active',
            'credentials' => [
                'api_key' => 'demo-fake-factorial-key',
                'base_url' => 'https://api.factorialhr.com',
            ],
        ]);

        $this->odooConfig = ProviderConfig::factory()->create([
            'tenant_id' => $this->tenant->id,
            'provider_type' => 'odoo',
            'provider_name' => 'Odoo Test',
            'status' => 'active',
            'credentials' => [
                'url' => 'https://demo.odoo.local',
                'database' => 'demo',
                'username' => 'demo',
                'password' => 'demo-fake-password',
            ],
        ]);
    }

    /** @test */
    public function it_can_list_sync_jobs(): void
    {
        TenantContext::setTenant($this->tenant);
        SyncJob::factory()->count(3)->create();
        TenantContext::clear();

        $response = $this->actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->getJson('/api/sync/jobs');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data',
                'meta' => ['pagination'],
            ]);
    }

    /** @test */
    public function it_can_trigger_a_sync_job(): void
    {
        $response = $this->actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/sync/trigger', [
                'job_type' => 'employee_sync',
                'source_provider' => 'odoo',
                'target_provider' => 'factorial',
                'direction' => 'pull',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('dry_run', false)
            ->assertJsonStructure(['data' => ['job_id', 'status', 'result']]);
    }

    /** @test */
    public function it_can_trigger_dry_run_sync(): void
    {
        $response = $this->actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/sync/trigger', [
                'job_type' => 'employee_sync',
                'source_provider' => 'odoo',
                'target_provider' => 'factorial',
                'direction' => 'pull',
                'dry_run' => true,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('dry_run', true)
            ->assertJsonPath('result.metadata.dry_run', true);
    }

    /** @test */
    public function it_triggers_initial_load_with_preview(): void
    {
        $response = $this->actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/sync/trigger', [
                'job_type' => 'employee_sync',
                'source_provider' => 'odoo',
                'target_provider' => 'factorial',
                'direction' => 'pull',
                'initial_load' => true,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'preview_completed')
            ->assertJsonPath('awaiting_approval', true)
            ->assertJsonStructure(['dry_run_result']);
    }

    /** @test */
    public function it_validates_inactive_providers(): void
    {
        $this->factorialConfig->update(['status' => 'inactive']);

        $response = $this->actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/sync/trigger', [
                'job_type' => 'employee_sync',
                'source_provider' => 'odoo',
                'target_provider' => 'factorial',
                'direction' => 'pull',
            ]);

        $response->assertStatus(400)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', fn ($msg) => str_contains($msg, 'not configured or active'));
    }

    /** @test */
    public function it_validates_same_source_and_target(): void
    {
        $response = $this->actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/sync/trigger', [
                'job_type' => 'employee_sync',
                'source_provider' => 'odoo',
                'target_provider' => 'odoo',
                'direction' => 'pull',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['target_provider']);
    }

    /** @test */
    public function it_can_cancel_running_job(): void
    {
        TenantContext::setTenant($this->tenant);
        $job = SyncJob::factory()->create(['status' => 'running']);
        TenantContext::clear();

        $response = $this->actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson("/api/sync/jobs/{$job->id}/cancel");

        $response->assertOk()
            ->assertJsonPath('success', true);
    }

    /** @test */
    public function it_cannot_cancel_non_running_job(): void
    {
        TenantContext::setTenant($this->tenant);
        $job = SyncJob::factory()->create(['status' => 'completed']);
        TenantContext::clear();

        $response = $this->actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson("/api/sync/jobs/{$job->id}/cancel");

        $response->assertStatus(400)
            ->assertJsonPath('success', false);
    }

    /** @test */
    public function it_returns_job_logs(): void
    {
        TenantContext::setTenant($this->tenant);
        $job = SyncJob::factory()->create();
        $job->logs()->createMany([
            ['entity_type' => 'employee', 'operation' => 'create', 'status' => 'success'],
            ['entity_type' => 'employee', 'operation' => 'update', 'status' => 'success'],
        ]);
        TenantContext::clear();

        $response = $this->actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->getJson("/api/sync/jobs/{$job->id}/logs");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');
    }

    /** @test */
    public function it_requires_tenant_header(): void
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/sync/jobs');

        $response->assertUnauthorized()
            ->assertJsonPath('success', false);
    }
}
