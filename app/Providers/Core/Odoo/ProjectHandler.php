<?php

declare(strict_types=1);

namespace App\Providers\Core\Odoo;

use App\Contracts\Provider\EntityHandlerInterface;
use App\Providers\Core\OdooProvider;

/**
 * Odoo Project Handler
 *
 * Handles project.project entity operations for Odoo.
 */
readonly class ProjectHandler implements EntityHandlerInterface
{
    public function __construct(
        private OdooProvider $provider,
    ) {
    }

    public function getEntityType(): string
    {
        return 'project';
    }

    public function fetch(array $filters = []): array
    {
        // TODO: Implement Odoo search_read for project.project
        return [];
    }

    public function fetchOne(string $id): ?array
    {
        // TODO: Implement Odoo read for project.project
        return null;
    }

    public function create(array $data): array
    {
        // TODO: Implement Odoo create for project.project
        return $data;
    }

    public function update(string $id, array $data): array
    {
        // TODO: Implement Odoo write for project.project
        return $data;
    }

    public function delete(string $id): bool
    {
        // TODO: Implement Odoo unlink for project.project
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
            'date_start' => ['type' => 'date', 'required' => false],
            'date' => ['type' => 'date', 'required' => false], // end date
            'active' => ['type' => 'boolean', 'default' => true],
            'partner_id' => ['type' => 'many2one', 'model' => 'res.partner', 'required' => false],
            'user_id' => ['type' => 'many2one', 'model' => 'res.users', 'required' => false], // project manager
        ];
    }

    public function exists(string $id): bool
    {
        return $this->fetchOne($id) !== null;
    }
}
