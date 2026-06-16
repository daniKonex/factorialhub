<?php

declare(strict_types=1);

namespace App\Services\Tenant;

use App\Models\Platform\Tenant;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Tenant Context Service
 *
 * Manages the current tenant context for multi-tenant operations.
 * Handles tenant resolution and database connection switching.
 */
class TenantContext
{
    private static ?Tenant $currentTenant = null;

    /**
     * Set the current tenant context.
     */
    public static function setTenant(Tenant $tenant): void
    {
        if (!$tenant->isActive()) {
            throw new InvalidArgumentException(
                "Tenant {$tenant->id} is not active (status: {$tenant->status})"
            );
        }

        self::$currentTenant = $tenant;
        self::configureTenantConnection($tenant);
    }

    /**
     * Get the current tenant.
     */
    public static function getTenant(): ?Tenant
    {
        return self::$currentTenant;
    }

    /**
     * Check if a tenant is currently set.
     */
    public static function hasTenant(): bool
    {
        return self::$currentTenant !== null;
    }

    /**
     * Get the current tenant ID.
     */
    public static function getTenantId(): ?string
    {
        return self::$currentTenant?->id;
    }

    /**
     * Clear the current tenant context.
     */
    public static function clear(): void
    {
        self::$currentTenant = null;
    }

    /**
     * Execute a callback within a tenant context.
     */
    public static function executeForTenant(Tenant $tenant, callable $callback): mixed
    {
        $previousTenant = self::$currentTenant;

        try {
            self::setTenant($tenant);
            return $callback();
        } finally {
            self::$currentTenant = $previousTenant;
            if ($previousTenant !== null) {
                self::configureTenantConnection($previousTenant);
            }
        }
    }

    /**
     * Configure the database connection for a tenant.
     */
    private static function configureTenantConnection(Tenant $tenant): void
    {
        $connectionName = 'tenant';
        $databaseName = $tenant->getFullDatabaseName();

        // Configure tenant connection dynamically
        Config::set("database.connections.{$connectionName}", [
            'driver' => 'mysql',
            'host' => Config::get('database.connections.platform.host'),
            'port' => Config::get('database.connections.platform.port'),
            'database' => $databaseName,
            'username' => Config::get('database.connections.platform.username'),
            'password' => Config::get('database.connections.platform.password'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => null,
        ]);

        // Purge and reconnect to ensure fresh connection
        DB::purge($connectionName);
    }

    /**
     * Ensure a tenant context is set.
     */
    public static function requireTenant(): Tenant
    {
        if (!self::hasTenant()) {
            throw new InvalidArgumentException('No tenant context is set');
        }

        return self::$currentTenant;
    }
}
