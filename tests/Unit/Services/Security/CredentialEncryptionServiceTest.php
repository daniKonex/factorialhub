<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Security;

use App\Services\Security\CredentialEncryptionService;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Unit tests for CredentialEncryptionService.
 * 
 * Tests ensure credentials are properly encrypted, decrypted, and masked.
 * Uses fake credentials - no real API keys or passwords.
 */
class CredentialEncryptionServiceTest extends TestCase
{
    private CredentialEncryptionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CredentialEncryptionService();
    }

    /** @test */
    public function it_encrypts_and_decrypts_credentials(): void
    {
        $credentials = [
            'api_key' => 'demo-fake-api-key-for-testing-only',
            'base_url' => 'https://api.example.com',
            'username' => 'demo_user',
        ];

        $encrypted = $this->service->encrypt($credentials);
        $this->assertNotEquals(json_encode($credentials), $encrypted);
        $this->assertIsString($encrypted);

        $decrypted = $this->service->decrypt($encrypted);
        $this->assertEquals($credentials, $decrypted);
    }

    /** @test */
    public function it_masks_sensitive_credentials(): void
    {
        $credentials = [
            'api_key' => 'sk-demo123456789',
            'password' => 'demo-password-secret',
            'token' => 'bearer-demo-token',
            'public_id' => 'public-123', // Should not be masked
        ];

        $masked = $this->service->mask($credentials);

        // Sensitive fields should be masked
        $this->assertStringContainsString('***', $masked['api_key']);
        $this->assertStringContainsString('***', $masked['password']);
        $this->assertStringContainsString('***', $masked['token']);

        // Public fields should not be masked
        $this->assertEquals('public-123', $masked['public_id']);
    }

    /** @test */
    public function it_detects_encrypted_strings(): void
    {
        $credentials = ['api_key' => 'demo-fake-key'];
        $encrypted = $this->service->encrypt($credentials);

        $this->assertTrue($this->service->isEncrypted($encrypted));
        $this->assertFalse($this->service->isEncrypted('plain text'));
        $this->assertFalse($this->service->isEncrypted(''));
        $this->assertFalse($this->service->isEncrypted(null));
    }

    /** @test */
    public function it_throws_exception_for_empty_credentials(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->encrypt([]);
    }

    /** @test */
    public function it_rotates_encryption_key(): void
    {
        $credentials = [
            'api_key' => 'demo-fake-api-key',
            'secret' => 'demo-secret-value',
        ];

        $encrypted1 = $this->service->encrypt($credentials);
        $encrypted2 = $this->service->rotate($encrypted1);

        // Should be different encrypted strings
        $this->assertNotEquals($encrypted1, $encrypted2);

        // But decrypt to same values
        $decrypted = $this->service->decrypt($encrypted2);
        $this->assertEquals($credentials, $decrypted);
    }

    /** @test */
    public function it_handles_null_values_in_credentials(): void
    {
        $credentials = [
            'api_key' => 'demo-fake-key',
            'optional_field' => null,
            'empty_field' => '',
        ];

        $encrypted = $this->service->encrypt($credentials);
        $decrypted = $this->service->decrypt($encrypted);

        // Null and empty values should be filtered out during encryption
        $this->assertArrayHasKey('api_key', $decrypted);
        $this->assertArrayNotHasKey('optional_field', $decrypted);
        $this->assertArrayNotHasKey('empty_field', $decrypted);
    }

    /** @test */
    public function it_handles_versioned_payload(): void
    {
        $credentials = ['api_key' => 'demo-key-v1'];
        $encrypted = $this->service->encrypt($credentials);

        // Decrypt and check structure
        $decryptedString = \Illuminate\Support\Facades\Crypt::decryptString($encrypted);
        $payload = json_decode($decryptedString, true);

        $this->assertArrayHasKey('v', $payload);
        $this->assertArrayHasKey('data', $payload);
        $this->assertArrayHasKey('ts', $payload);
        $this->assertEquals(1, $payload['v']);
        $this->assertEquals($credentials, $payload['data']);
    }
}
