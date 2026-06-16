<?php

declare(strict_types=1);

namespace App\Contracts\Provider;

/**
 * Tenant Adapter Interface
 *
 * Provides tenant-specific customizations on top of core provider functionality.
 * Each tenant can have custom adapters for different providers.
 */
interface TenantAdapterInterface
{
    /**
     * Get the provider type this adapter extends.
     */
    public function getProviderType(): string;

    /**
     * Transform data before sending to the external system.
     * Called during push operations.
     */
    public function transformForPush(array $data, string $entityType): array;

    /**
     * Transform data after receiving from the external system.
     * Called during pull operations.
     */
    public function transformForPull(array $data, string $entityType): array;

    /**
     * Get custom field mappings for this tenant.
     *
     * @return array Field mapping overrides
     */
    public function getCustomMappings(string $entityType): array;

    /**
     * Get custom matching keys for entity resolution.
     */
    public function getMatchingKeys(string $entityType): array;

    /**
     * Validate data before synchronization.
     *
     * @throws \InvalidArgumentException if validation fails
     */
    public function validate(array $data, string $entityType, string $operation): void;

    /**
     * Handle provider-specific errors.
     */
    public function handleError(\Exception $e, string $operation, array $context): ?array;

    /**
     * Get custom filters for fetch operations.
     */
    public function getCustomFilters(string $entityType): array;
}
