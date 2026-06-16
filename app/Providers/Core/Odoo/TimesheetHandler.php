<?php

declare(strict_types=1);

namespace App\Providers\Core\Odoo;

use App\Contracts\Provider\EntityHandlerInterface;
use App\Providers\Core\OdooProvider;

/**
 * Odoo Timesheet Handler
 *
 * Handles account.analytic.line entity operations for Odoo timesheets.
 */
readonly class TimesheetHandler implements EntityHandlerInterface
{
    public function __construct(
        private OdooProvider $provider,
    ) {
    }

    public function getEntityType(): string
    {
        return 'timesheet';
    }

    public function fetch(array $filters = []): array
    {
        // TODO: Implement Odoo search_read for account.analytic.line
        // Filter for timesheet lines (is_timesheet = true)
        return [];
    }

    public function fetchOne(string $id): ?array
    {
        // TODO: Implement Odoo read for account.analytic.line
        return null;
    }

    public function create(array $data): array
    {
        // TODO: Implement Odoo create for account.analytic.line
        return $data;
    }

    public function update(string $id, array $data): array
    {
        // TODO: Implement Odoo write for account.analytic.line
        return $data;
    }

    public function delete(string $id): bool
    {
        // TODO: Implement Odoo unlink for account.analytic.line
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
            'employee_id' => ['type' => 'many2one', 'model' => 'hr.employee', 'required' => true],
            'project_id' => ['type' => 'many2one', 'model' => 'project.project', 'required' => false],
            'task_id' => ['type' => 'many2one', 'model' => 'project.task', 'required' => false],
            'date' => ['type' => 'date', 'required' => true],
            'unit_amount' => ['type' => 'float', 'required' => true], // hours
            'name' => ['type' => 'string', 'required' => false], // description
            'user_id' => ['type' => 'many2one', 'model' => 'res.users', 'required' => false],
        ];
    }

    public function exists(string $id): bool
    {
        return $this->fetchOne($id) !== null;
    }
}
