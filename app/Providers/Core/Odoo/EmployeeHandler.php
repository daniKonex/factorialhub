<?php

declare(strict_types=1);

namespace App\Providers\Core\Odoo;

use App\Contracts\Provider\EntityHandlerInterface;
use App\Providers\Core\OdooProvider;

/**
 * Odoo Employee Handler
 *
 * Handles hr.employee entity operations for Odoo.
 */
readonly class EmployeeHandler implements EntityHandlerInterface
{
    public function __construct(
        private OdooProvider $provider,
    ) {
    }

    public function getEntityType(): string
    {
        return 'employee';
    }

    public function fetch(array $filters = []): array
    {
        // TODO: Implement Odoo search_read for hr.employee
        // $domain = $this->buildDomain($filters);
        // $fields = $this->getFieldNames();
        // return $this->provider->searchRead('hr.employee', $domain, $fields);
        return [];
    }

    public function fetchOne(string $id): ?array
    {
        // TODO: Implement Odoo read for single record
        // $records = $this->provider->searchRead('hr.employee', [['id', '=', $id]], []);
        // return $records[0] ?? null;
        return null;
    }

    public function create(array $data): array
    {
        // TODO: Implement Odoo create for hr.employee
        // $id = $this->provider->create('hr.employee', $this->mapData($data));
        // return ['id' => $id, ...$data];
        return $data;
    }

    public function update(string $id, array $data): array
    {
        // TODO: Implement Odoo write for hr.employee
        // $this->provider->write('hr.employee', [(int) $id], $this->mapData($data));
        return $data;
    }

    public function delete(string $id): bool
    {
        // TODO: Implement Odoo unlink for hr.employee
        // return $this->provider->unlink('hr.employee', [(int) $id]);
        return true;
    }

    public function search(array $criteria): array
    {
        // TODO: Implement Odoo search with domain
        return [];
    }

    public function getSchema(): array
    {
        return [
            'id' => ['type' => 'integer', 'read_only' => true],
            'name' => ['type' => 'string', 'required' => true],
            'work_email' => ['type' => 'string', 'required' => false],
            'work_phone' => ['type' => 'string', 'required' => false],
            'mobile_phone' => ['type' => 'string', 'required' => false],
            'identification_id' => ['type' => 'string', 'required' => false],
            'gender' => ['type' => 'selection', 'options' => ['male', 'female', 'other'], 'required' => false],
            'birthday' => ['type' => 'date', 'required' => false],
            'active' => ['type' => 'boolean', 'default' => true],
            'department_id' => ['type' => 'many2one', 'model' => 'hr.department', 'required' => false],
            'job_id' => ['type' => 'many2one', 'model' => 'hr.job', 'required' => false],
            'address_id' => ['type' => 'many2one', 'model' => 'res.partner', 'required' => false],
            'parent_id' => ['type' => 'many2one', 'model' => 'hr.employee', 'required' => false],
        ];
    }

    public function exists(string $id): bool
    {
        return $this->fetchOne($id) !== null;
    }

    /**
     * Map incoming data to Odoo field format.
     */
    private function mapData(array $data): array
    {
        $mapping = [
            'first_name' => 'name',
            'last_name' => null, // Combine into name
            'email' => 'work_email',
            'phone' => 'work_phone',
        ];

        $result = [];
        foreach ($data as $key => $value) {
            if (isset($mapping[$key]) && $mapping[$key] !== null) {
                $result[$mapping[$key]] = $value;
            } elseif ($key === 'last_name' && isset($data['first_name'])) {
                $result['name'] = $data['first_name'] . ' ' . $value;
            }
        }

        return $result;
    }

    /**
     * Build Odoo domain from filters.
     */
    private function buildDomain(array $filters): array
    {
        $domain = [];

        if (!empty($filters['active_only'])) {
            $domain[] = ['active', '=', true];
        }

        if (!empty($filters['updated_since'])) {
            $domain[] = ['write_date', '>=', $filters['updated_since']];
        }

        return $domain;
    }
}
