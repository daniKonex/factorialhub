<?php

declare(strict_types=1);

namespace App\Providers\Core;

use App\Contracts\Provider\ConnectionResult;
use App\Providers\Core\Odoo\EmployeeHandler;
use App\Providers\Core\Odoo\ProjectHandler;
use App\Providers\Core\Odoo\TaskHandler;
use App\Providers\Core\Odoo\TimesheetHandler;
use InvalidArgumentException;

/**
 * Odoo Provider
 *
 * Core implementation for Odoo ERP integration.
 * Supports both XML-RPC and JSON-RPC protocols.
 */
class OdooProvider extends BaseProvider
{
    private ?string $url = null;
    private ?string $database = null;
    private ?string $username = null;
    private ?string $password = null;
    private ?string $apiKey = null; // For API key authentication
    private int $uid = 0; // User ID after authentication

    public function getType(): string
    {
        return 'odoo';
    }

    public function getName(): string
    {
        return 'Odoo ERP';
    }

    public function testConnection(): ConnectionResult
    {
        $this->requireConfiguration();

        try {
            // TODO: Implement actual Odoo connection test
            // This should authenticate and verify version/permissions
            return ConnectionResult::success(
                'Connected to Odoo ERP',
                [
                    'url' => $this->url,
                    'database' => $this->database,
                    'protocol' => $this->getProtocol(),
                ]
            );
        } catch (\Exception $e) {
            return ConnectionResult::failure(
                'Failed to connect to Odoo ERP',
                $e->getMessage()
            );
        }
    }

    protected function validateCredentials(array $credentials): void
    {
        $required = ['url', 'database'];

        foreach ($required as $field) {
            if (empty($credentials[$field])) {
                throw new InvalidArgumentException(
                    "Required credential '{$field}' is missing for Odoo provider"
                );
            }
        }

        // Require either username+password OR api_key
        if (empty($credentials['api_key']) && (empty($credentials['username']) || empty($credentials['password']))) {
            throw new InvalidArgumentException(
                "Odoo provider requires either 'api_key' or 'username' + 'password'"
            );
        }
    }

    protected function initializeEntityHandlers(): void
    {
        $this->url = rtrim($this->getCredential('url'), '/');
        $this->database = $this->getCredential('database');
        $this->username = $this->getCredential('username');
        $this->password = $this->getCredential('password');
        $this->apiKey = $this->getCredential('api_key');

        // Register entity handlers
        $this->registerEntityHandler(new EmployeeHandler($this));
        $this->registerEntityHandler(new ProjectHandler($this));
        $this->registerEntityHandler(new TaskHandler($this));
        $this->registerEntityHandler(new TimesheetHandler($this));
    }

    /**
     * Get the protocol being used (xmlrpc or jsonrpc).
     */
    public function getProtocol(): string
    {
        return $this->getSetting('protocol', 'jsonrpc');
    }

    /**
     * Get Odoo version.
     */
    public function getVersion(): string
    {
        $this->requireConfiguration();
        // TODO: Implement version detection
        return $this->getSetting('version', '17.0');
    }

    /**
     * Execute a method on an Odoo model.
     */
    public function execute(string $model, string $method, array $args = []): array
    {
        $this->requireConfiguration();
        // TODO: Implement actual Odoo RPC call
        return [];
    }

    /**
     * Search and read records from Odoo.
     */
    public function searchRead(string $model, array $domain = [], array $fields = [], int $limit = 0): array
    {
        $this->requireConfiguration();
        // TODO: Implement search_read operation
        return [];
    }

    /**
     * Create a record in Odoo.
     */
    public function create(string $model, array $values): int
    {
        $this->requireConfiguration();
        // TODO: Implement create operation
        return 0;
    }

    /**
     * Update a record in Odoo.
     */
    public function write(string $model, array $ids, array $values): bool
    {
        $this->requireConfiguration();
        // TODO: Implement write operation
        return true;
    }

    /**
     * Unlink (delete) records from Odoo.
     */
    public function unlink(string $model, array $ids): bool
    {
        $this->requireConfiguration();
        // TODO: Implement unlink operation
        return true;
    }

    /**
     * Get the authenticated user ID.
     */
    public function getUid(): int
    {
        $this->requireConfiguration();
        return $this->uid;
    }

    /**
     * Get the database name.
     */
    public function getDatabase(): string
    {
        $this->requireConfiguration();
        return $this->database;
    }

    /**
     * Get the Odoo URL.
     */
    public function getUrl(): string
    {
        $this->requireConfiguration();
        return $this->url;
    }
}
