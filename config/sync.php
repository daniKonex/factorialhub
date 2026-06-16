<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Sync Engine Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the synchronization engine including
    | idempotency, retries, and circuit breaker settings.
    |
    */

    'idempotency' => [
        // TTL for fingerprint cache in seconds (30 days default)
        'ttl' => env('SYNC_IDEMPOTENCY_TTL', 86400 * 30),
        // Store fingerprints in database as well as cache
        'persist' => true,
    ],

    'retries' => [
        'max_attempts' => env('SYNC_MAX_RETRIES', 3),
        'backoff' => [
            'type' => 'exponential',
            'base' => 2,
            'max_delay' => 300, // seconds
        ],
    ],

    'circuit_breaker' => [
        'enabled' => true,
        'failure_threshold' => 5,
        'recovery_timeout' => 60, // seconds
        'half_open_max_calls' => 3,
    ],

    'batch_size' => [
        'default' => 100,
        'max' => 500,
    ],

    'queue' => [
        'connection' => env('SYNC_QUEUE_CONNECTION', 'redis'),
        'queue' => env('SYNC_QUEUE_NAME', 'sync'),
        'priority_queues' => [
            'critical' => 'sync-critical',
            'normal' => 'sync',
            'low' => 'sync-low',
        ],
    ],

    'providers' => [
        'factorial' => [
            'base_url' => env('FACTORIAL_BASE_URL', 'https://api.factorialhr.com'),
            'timeout' => 30,
            'retry_on_timeout' => true,
        ],
        'odoo' => [
            'timeout' => 60,
            'retry_on_timeout' => true,
        ],
    ],
];
