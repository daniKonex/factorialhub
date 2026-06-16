<?php

declare(strict_types=1);

namespace App\Contracts\Provider;

/**
 * Connection Result Value Object
 *
 * Immutable result of a provider connection test.
 */
readonly class ConnectionResult
{
    public function __construct(
        private bool $success,
        private string $message,
        private ?array $metadata = null,
        private ?string $error = null,
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function isFailure(): bool
    {
        return !$this->success;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public static function success(string $message, ?array $metadata = null): self
    {
        return new self(true, $message, $metadata);
    }

    public static function failure(string $message, ?string $error = null, ?array $metadata = null): self
    {
        return new self(false, $message, $metadata, $error);
    }
}
