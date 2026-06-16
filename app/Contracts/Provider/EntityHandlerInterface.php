<?php

declare(strict_types=1);

namespace App\Contracts\Provider;

/**
 * Entity Handler Interface
 *
 * Handles CRUD operations for a specific entity type within a provider.
 */
interface EntityHandlerInterface
{
    /**
     * Get the entity type this handler manages.
     */
    public function getEntityType(): string;

    /**
     * Fetch entities from the external system.
     *
     * @param array $filters Optional filters (date range, status, etc.)
     * @return array List of entity data arrays
     */
    public function fetch(array $filters = []): array;

    /**
     * Fetch a single entity by ID.
     */
    public function fetchOne(string $id): ?array;

    /**
     * Create an entity in the external system.
     */
    public function create(array $data): array;

    /**
     * Update an entity in the external system.
     */
    public function update(string $id, array $data): array;

    /**
     * Delete an entity from the external system.
     */
    public function delete(string $id): bool;

    /**
     * Search for entities by criteria.
     */
    public function search(array $criteria): array;

    /**
     * Get the field schema for this entity type.
     *
     * @return array Field definitions with types
     */
    public function getSchema(): array;

    /**
     * Check if an entity exists by external ID.
     */
    public function exists(string $id): bool;
}
