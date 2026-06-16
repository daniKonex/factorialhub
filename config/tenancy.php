<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Multi-Tenant Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the multi-tenant architecture including
    | database connection settings and tenant resolution.
    |
    */

    'database' => [
        'platform_connection' => env('DB_PLATFORM_CONNECTION', 'platform'),
        'tenant_connection' => env('DB_TENANT_CONNECTION', 'tenant'),
        'tenant_prefix' => env('DB_TENANT_PREFIX', 'factorialhub_tenant_'),
    ],

    'resolution' => [
        'header_name' => 'X-Tenant-ID',
        'api_key_header' => 'X-API-Key',
    ],

    'isolation' => [
        // Each tenant has a separate database
        'database_per_tenant' => true,
        // Tenants can be on separate database servers
        'distributed' => env('TENANT_DISTRIBUTED', false),
    ],
];
