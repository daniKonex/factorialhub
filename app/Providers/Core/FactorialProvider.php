<?php

declare(strict_types=1);

namespace App\Providers\Core;

use App\Contracts\Provider\ConnectionResult;
use App\Providers\Core\Factorial\EmployeeHandler;
use App\Providers\Core\Factorial\ProjectHandler;
use App\Providers\Core\Factorial\TaskHandler;
use App\Providers\Core\Factorial\TimeTrackingHandler;
use InvalidArgumentException;

/**
 * Factorial Provider
 *
 * Core implementation for Factorial HR API integration.
 * Handles authentication and entity operations for Factorial.
 */
class FactorialProvider extends BaseProvider
{
    private ?string $apiKey = null;
    private ?string $baseUrl = null;

    public function getType(): string
    {
        return 'factorial';
    }

    public function getName(): string
    {
        return 'Factorial HR';
    }

    public function testConnection(): ConnectionResult
    {
        $this->requireConfiguration();

        try {
            // TODO: Implement actual API health check
            // For now, return success if properly configured
            return ConnectionResult::success(
                'Connected to Factorial API',
                ['base_url' => $this->baseUrl]
            );
        } catch (\Exception $e) {
            return ConnectionResult::failure(
                'Failed to connect to Factorial API',
                $e->getMessage()
            );
        }
    }

    protected function validateCredentials(array $credentials): void
    {
        $required = ['api_key'];

        foreach ($required as $field) {
            if (empty($credentials[$field])) {
                throw new InvalidArgumentException(
                    "Required credential '{$field}' is missing for Factorial provider"
                );
            }
        }
    }

    protected function initializeEntityHandlers(): void
    {
        $this->apiKey = $this->getCredential('api_key');
        $this->baseUrl = $this->getCredential('base_url', 'https://api.factorialhr.com');

        // Register entity handlers
        $this->registerEntityHandler(new EmployeeHandler($this));
        $this->registerEntityHandler(new ProjectHandler($this));
        $this->registerEntityHandler(new TaskHandler($this));
        $this->registerEntityHandler(new TimeTrackingHandler($this));
    }

    /**
     * Get the API key.
     */
    public function getApiKey(): string
    {
        $this->requireConfiguration();
        return $this->apiKey;
    }

    /**
     * Get the base URL.
     */
    public function getBaseUrl(): string
    {
        $this->requireConfiguration();
        return $this->baseUrl;
    }

    /**
     * Make an authenticated API request.
     */
    public function request(string $method, string $endpoint, array $data = []): array
    {
        $this->requireConfiguration();

        // TODO: Implement actual HTTP client integration
        // This is a placeholder for the actual implementation
        return [];
    }
}
