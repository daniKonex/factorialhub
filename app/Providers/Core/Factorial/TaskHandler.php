<?php

declare(strict_types=1);

namespace App\Providers\Core\Factorial;

use App\Contracts\Provider\EntityHandlerInterface;
use App\Providers\Core\FactorialProvider;

/**
 * Factorial Task Handler
 *
 * Handles task entity operations for Factorial API.
 */
readonly class TaskHandler implements EntityHandlerInterface
{
    public function __construct(
        private FactorialProvider $provider,
    ) {
    }

    public function getEntityType(): string
    {
        return 'task';
    }

    public function fetch(array $filters = []): array
    {
        // TODO: Implement actual API call
        return [];
    }

    public function fetchOne(string $id): ?array
    {
        // TODO: Implement actual API call
        return null;
    }

    public function create(array $data): array
    {
        // TODO: Implement actual API call
        return $data;
    }

    public function update(string $id, array $data): array
    {
        // TODO: Implement actual API call
        return $data;
    }

    public function delete(string $id): bool
    {
        // TODO: Implement actual API call
        return true;
    }

    public function search(array $criteria): array
    {
        return [];
    }

    public function getSchema(): array
    {
        return [
            'id' => ['type' => 'integer', 'read_only' => true],
            'name' => ['type' => 'string', 'required' => true],
            'description' => ['type' => 'string', 'required' => false],
            'project_id' => ['type' => 'integer', 'required' => false],
            'active' => ['type' => 'boolean', 'default' => true],
        ];
    }

    public function exists(string $id): bool
    {
        return $this->fetchOne($id) !== null;
    }
}
