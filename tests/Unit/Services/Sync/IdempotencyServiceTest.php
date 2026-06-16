<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Sync;

use App\Models\Tenant\EntityMapping;
use App\Services\Sync\Idempotency\IdempotencyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Unit tests for IdempotencyService.
 */
class IdempotencyServiceTest extends TestCase
{
    use RefreshDatabase;

    private IdempotencyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new IdempotencyService();
    }

    /** @test */
    public function it_generates_deterministic_fingerprints(): void
    {
        $entity = [
            'id' => '123',
            'name' => 'Test Entity',
            'email' => 'test@example.com',
        ];

        $mapping = new EntityMapping([
            'source_type' => 'odoo_employee',
            'target_type' => 'factorial_employee',
            'field_mappings' => [['source_field' => 'email', 'target_field' => 'email']],
        ]);

        $fingerprint1 = $this->service->generateFingerprint(
            $entity,
            'odoo',
            'factorial',
            $mapping
        );

        $fingerprint2 = $this->service->generateFingerprint(
            $entity,
            'odoo',
            'factorial',
            $mapping
        );

        // Same input should produce same fingerprint
        $this->assertEquals($fingerprint1, $fingerprint2);
        $this->assertIsString($fingerprint1);
        $this->assertEquals(64, strlen($fingerprint1)); // SHA-256 hex length
    }

    /** @test */
    public function it_detects_meaningful_changes(): void
    {
        $original = ['id' => '1', 'name' => 'John', 'email' => 'john@example.com'];
        $sameContent = ['id' => '1', 'name' => 'John', 'email' => 'john@example.com'];
        $differentContent = ['id' => '1', 'name' => 'Jane', 'email' => 'jane@example.com'];

        $this->assertFalse($this->service->hasMeaningfulChanges($original, $sameContent));
        $this->assertTrue($this->service->hasMeaningfulChanges($original, $differentContent));
    }

    /** @test */
    public function it_ignores_metadata_changes(): void
    {
        $original = [
            'id' => '1',
            'name' => 'John',
            'created_at' => '2024-01-01',
            'updated_at' => '2024-01-01',
        ];
        $withUpdatedTimestamp = [
            'id' => '1',
            'name' => 'John',
            'created_at' => '2024-01-01',
            'updated_at' => '2024-01-15', // Changed timestamp only
        ];

        // Timestamp changes should not be considered meaningful
        $this->assertFalse($this->service->hasMeaningfulChanges($original, $withUpdatedTimestamp));
    }

    /** @test */
    public function it_marks_and_checks_processed_fingerprints(): void
    {
        $fingerprint = 'test-fingerprint-' . uniqid();

        // Initially not processed
        $this->assertFalse($this->service->isProcessed($fingerprint));

        // Mark as processed
        $this->service->markProcessed($fingerprint);

        // Now should be processed
        $this->assertTrue($this->service->isProcessed($fingerprint));
    }

    /** @test */
    public function it_generates_different_fingerprints_for_different_mappings(): void
    {
        $entity = ['id' => '1', 'name' => 'Test'];

        $mapping1 = new EntityMapping([
            'source_type' => 'odoo_employee',
            'target_type' => 'factorial_employee',
        ]);

        $mapping2 = new EntityMapping([
            'source_type' => 'odoo_employee',
            'target_type' => 'sap_employee',
        ]);

        $fp1 = $this->service->generateFingerprint($entity, 'odoo', 'factorial', $mapping1);
        $fp2 = $this->service->generateFingerprint($entity, 'odoo', 'sap', $mapping2);

        $this->assertNotEquals($fp1, $fp2);
    }
}
