<?php

declare(strict_types=1);

namespace App\Providers\Core\Factorial;

use App\Contracts\Provider\EntityHandlerInterface;
use App\Providers\Core\FactorialProvider;

/**
 * Factorial Time Tracking Handler
 *
 * Handles time tracking/timesheet entity operations for Factorial API.
 */
readonly class TimeTrackingHandler implements EntityHandlerInterface
{
    public function __construct(
        private FactorialProvider $provider,
    ) {
    }

    public function getEntityType(): string
    {
        return 'time_tracking';
    }

    public function fetch(array $filters = []): array
    {
        // TODO: Implement actual API call
        // GET /api/v1/attendance/shifts or similar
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
            'employee_id' => ['type' => 'integer', 'required' => true],
            'project_id' => ['type' => 'integer', 'required' => false],
            'task_id' => ['type' => 'integer', 'required' => false],
            'date' => ['type' => 'date', 'required' => true],
            'start_time' => ['type' => 'datetime', 'required' => true],
            'end_time' => ['type' => 'datetime', 'required' => true],
            'hours' => ['type' => 'float', 'required' => false],
            'description' => ['type' => 'string', 'required' => false],
        ];
    }

    public function exists(string $id): bool
    {
        return $this->fetchOne($id) !== null;
    }
}
