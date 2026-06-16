<?php

declare(strict_types=1);

namespace App\Providers\Core;

use App\Contracts\Provider\ConnectionResult;
use App\Contracts\Provider\EntityHandlerInterface;
use App\Contracts\Provider\ProviderInterface;
use InvalidArgumentException;

/**
 * Base Provider
 *
 * Abstract base class for all provider implementations.
 * Provides common functionality and enforces contract compliance.
 */
abstract class BaseProvider implements ProviderInterface
{
    protected array $credentials = [];
    protected array $settings = [];
    protected bool $configured = false;

    /**
     * Entity handlers registry.
     *
     * @var array<string, EntityHandlerInterface>
     */
    protected array $entityHandlers = [];

    public function configure(array $credentials, ?array $settings = null): void
    {
        $this->validateCredentials($credentials);
        $this->credentials = $credentials;
        $this->settings = $settings ?? [];
        $this->configured = true;
        $this->initializeEntityHandlers();
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function getEntityHandler(string $entityType): ?EntityHandlerInterface
    {
        return $this->entityHandlers[$entityType] ?? null;
    }

    public function getAvailableEntities(): array
    {
        return array_keys($this->entityHandlers);
    }

    public function getMetadata(): array
    {
        return [
            'type' => $this->getType(),
            'name' => $this->getName(),
            'configured' => $this->isConfigured(),
            'available_entities' => $this->getAvailableEntities(),
        ];
    }

    /**
     * Ensure the provider is configured before operations.
     *
     * @throws InvalidArgumentException
     */
    protected function requireConfiguration(): void
    {
        if (!$this->configured) {
            throw new InvalidArgumentException(
                "Provider {$this->getName()} is not configured. Call configure() first."
            );
        }
    }

    /**
     * Get a credential value.
     */
    protected function getCredential(string $key, mixed $default = null): mixed
    {
        return $this->credentials[$key] ?? $default;
    }

    /**
     * Get a setting value.
     */
    protected function getSetting(string $key, mixed $default = null): mixed
    {
        return $this->settings[$key] ?? $default;
    }

    /**
     * Register an entity handler.
     */
    protected function registerEntityHandler(EntityHandlerInterface $handler): void
    {
        $this->entityHandlers[$handler->getEntityType()] = $handler;
    }

    /**
     * Validate required credentials.
     *
     * @throws InvalidArgumentException
     */
    abstract protected function validateCredentials(array $credentials): void;

    /**
     * Initialize entity handlers after configuration.
     */
    abstract protected function initializeEntityHandlers(): void;
}
