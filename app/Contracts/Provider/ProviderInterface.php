<?php

declare(strict_types=1);

namespace App\Contracts\Provider;

/**
 * Provider Interface
 *
 * Base contract for all external system providers (Factorial, Odoo, etc.)
 */
interface ProviderInterface
{
    /**
     * Get the provider type identifier.
     */
    public function getType(): string;

    /**
     * Get the provider display name.
     */
    public function getName(): string;

    /**
     * Configure the provider with credentials and settings.
     */
    public function configure(array $credentials, ?array $settings = null): void;

    /**
     * Test the connection to the external system.
     */
    public function testConnection(): ConnectionResult;

    /**
     * Check if the provider is properly configured.
     */
    public function isConfigured(): bool;

    /**
     * Get available entities that can be synchronized.
     *
     * @return array<string> List of entity types
     */
    public function getAvailableEntities(): array;

    /**
     * Get the entity handler for a specific entity type.
     */
    public function getEntityHandler(string $entityType): ?EntityHandlerInterface;

    /**
     * Get provider-specific metadata (version, capabilities, etc.)
     */
    public function getMetadata(): array;
}
