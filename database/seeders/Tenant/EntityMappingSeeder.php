<?php

declare(strict_types=1);

namespace Database\Seeders\Tenant;

use App\Models\Platform\Tenant;
use App\Models\Tenant\EntityMapping;
use App\Services\Tenant\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Entity Mapping Seeder
 *
 * Creates sample entity mappings for the demo tenant.
 */
class EntityMappingSeeder extends Seeder
{
    public function run(): void
    {
        $demoTenant = Tenant::where('slug', 'demo-tenant')->first();

        if (!$demoTenant) {
            return;
        }

        // Set tenant context
        TenantContext::setTenant($demoTenant);

        $mappings = [
            // Employee mapping: Odoo → Factorial
            [
                'source_type' => 'odoo_hr_employee',
                'target_type' => 'factorial_employee',
                'direction' => 'bidirectional',
                'field_mappings' => [
                    [
                        'source_field' => 'name',
                        'target_field' => 'full_name',
                        'transformer' => 'direct',
                        'transformer_options' => null,
                    ],
                    [
                        'source_field' => 'work_email',
                        'target_field' => 'email',
                        'transformer' => 'direct',
                        'transformer_options' => null,
                    ],
                    [
                        'source_field' => 'work_phone',
                        'target_field' => 'phone_number',
                        'transformer' => 'direct',
                        'transformer_options' => null,
                    ],
                    [
                        'source_field' => 'department_id.name',
                        'target_field' => 'department',
                        'transformer' => 'direct',
                        'transformer_options' => null,
                    ],
                ],
                'matching_key' => 'email',
                'matching_options' => [
                    'case_sensitive' => false,
                    'trim_whitespace' => true,
                ],
            ],

            // Project mapping: Factorial → Odoo
            [
                'source_type' => 'factorial_project',
                'target_type' => 'odoo_project_project',
                'direction' => 'push',
                'field_mappings' => [
                    [
                        'source_field' => 'name',
                        'target_field' => 'name',
                        'transformer' => 'direct',
                        'transformer_options' => null,
                    ],
                    [
                        'source_field' => 'description',
                        'target_field' => 'description',
                        'transformer' => 'direct',
                        'transformer_options' => null,
                    ],
                    [
                        'source_field' => 'start_date',
                        'target_field' => 'date_start',
                        'transformer' => 'format',
                        'transformer_options' => ['format' => 'Y-m-d'],
                    ],
                ],
                'matching_key' => 'external_id',
                'matching_options' => [
                    'fallback_create' => true,
                ],
            ],

            // Task mapping: Bidirectional
            [
                'source_type' => 'factorial_task',
                'target_type' => 'odoo_project_task',
                'direction' => 'bidirectional',
                'field_mappings' => [
                    [
                        'source_field' => 'name',
                        'target_field' => 'name',
                        'transformer' => 'direct',
                        'transformer_options' => null,
                    ],
                    [
                        'source_field' => 'status',
                        'target_field' => 'stage_id',
                        'transformer' => 'lookup',
                        'transformer_options' => [
                            'values' => [
                                'todo' => 1,
                                'in_progress' => 2,
                                'done' => 3,
                            ],
                        ],
                    ],
                ],
                'matching_key' => 'email',
            ],
        ];

        foreach ($mappings as $index => $mappingData) {
            EntityMapping::firstOrCreate(
                [
                    'source_type' => $mappingData['source_type'],
                    'target_type' => $mappingData['target_type'],
                ],
                array_merge($mappingData, [
                    'status' => $index === 0 ? EntityMapping::STATUS_ACTIVE : EntityMapping::STATUS_DRAFT,
                    'version' => 1,
                ])
            );
        }

        $this->command->info('Entity mappings seeded for demo tenant:');
        $this->command->info('  - Employee (odoo_hr_employee ↔ factorial_employee) [ACTIVE]');
        $this->command->info('  - Project (factorial_project → odoo_project_project) [DRAFT]');
        $this->command->info('  - Task (factorial_task ↔ odoo_project_task) [DRAFT]');

        // Clear tenant context
        TenantContext::clear();
    }
}
