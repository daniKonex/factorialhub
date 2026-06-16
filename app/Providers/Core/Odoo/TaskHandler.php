<?php

declare(strict_types=1);

namespace App\Providers\Core\Odoo;

use App\Contracts\Provider\EntityHandlerInterface;
use App\Providers\Core\OdooProvider;

/**
 * Odoo Task Handler
 *
 * Handles project.task entity operations for Odoo.
 */
readonly class TaskHandler implements EntityHandlerInterface
{
    public function __construct(
        private OdooProvider $provider,
    ) {
    }

    public function getEntityType(): string
    {
        return 'task';
    }

    public function fetch(array $filters = []): array
    {
        // TODO: Implement Odoo search_read for project.task
        return [];
    }

    public function fetchOne(string $id): ?array
    {
        // TODO: Implement Odoo read for project.task
        return null;
    }

    public function create(array $data): array
    {
        // TODO: Implement Odoo create for project.task
        return $data;
    }

    public function update(string $id, array $data): array
    {
        // TODO: Implement Odoo write for project.task
        return $data;
    }

    public function delete(string $id): bool
    {
        // TODO: Implement Odoo unlink for project.task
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
            'description' => ['type' => 'text', 'required' => false],
            'project_id' => ['type' => 'many2one', 'model' => 'project.project', 'required' => true],
            'user_ids' => ['type' => 'many2many', 'model' => 'res.users', 'required' => false],
            'date_assign' => ['type' => 'date', 'required' => false],
            'date_end' => ['type' => 'date', 'required' => false],
            'date_deadline' => ['type' => 'date', 'required' => false],
            'active' => ['type' => 'boolean', 'default' => true],
            'stage_id' => ['type' => 'many2one', 'model' => 'project.task.type', 'required' => false],
        ];
    }

    public function exists(string $id): bool
    {
        return $this->fetchOne($id) !== null;
    }
}
