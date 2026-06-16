<?php

declare(strict_types=1);

namespace App\Providers\Core\Factorial;

use App\Contracts\Provider\EntityHandlerInterface;
use App\Providers\Core\FactorialProvider;

/**
 * Factorial Employee Handler
 *
 * Handles employee entity operations for Factorial API.
 */
readonly class EmployeeHandler implements EntityHandlerInterface
{
    public function __construct(
        private FactorialProvider $provider,
    ) {
    }

    public function getEntityType(): string
    {
        return 'employee';
    }

    public function fetch(array $filters = []): array
    {
        // TODO: Implement actual API call
        // GET /api/v1/employees
        return [];
    }

    public function fetchOne(string $id): ?array
    {
        // TODO: Implement actual API call
        // GET /api/v1/employees/{id}
        return null;
    }

    public function create(array $data): array
    {
        // TODO: Implement actual API call
        // POST /api/v1/employees
        return $data;
    }

    public function update(string $id, array $data): array
    {
        // TODO: Implement actual API call
        // PUT /api/v1/employees/{id}
        return $data;
    }

    public function delete(string $id): bool
    {
        // TODO: Implement actual API call
        // DELETE /api/v1/employees/{id}
        return true;
    }

    public function search(array $criteria): array
    {
        // TODO: Implement search functionality
        return [];
    }

    public function getSchema(): array
    {
        return [
            'id' => ['type' => 'integer', 'read_only' => true],
            'first_name' => ['type' => 'string', 'required' => true],
            'last_name' => ['type' => 'string', 'required' => true],
            'email' => ['type' => 'string', 'required' => true],
            'phone' => ['type' => 'string', 'required' => false],
            'identifier' => ['type' => 'string', 'required' => false],
            'identifier_type' => ['type' => 'string', 'required' => false],
            'birthday_on' => ['type' => 'date', 'required' => false],
            'start_date' => ['type' => 'date', 'required' => false],
            'termination_date' => ['type' => 'date', 'required' => false],
            'active' => ['type' => 'boolean', 'default' => true],
            'address' => ['type' => 'object', 'required' => false],
            'bank_account' => ['type' => 'object', 'required' => false],
        ];
    }

    public function exists(string $id): bool
    {
        return $this->fetchOne($id) !== null;
    }
}
