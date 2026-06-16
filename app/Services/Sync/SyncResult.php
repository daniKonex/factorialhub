<?php

declare(strict_types=1);

namespace App\Services\Sync;

/**
 * Sync Result Value Object
 *
 * Immutable result of a synchronization operation.
 */
readonly class SyncResult
{
    /**
     * @param bool $success Whether the sync was successful
     * @param int $total Total records processed
     * @param int $created Number of records created
     * @param int $updated Number of records updated
     * @param int $skipped Number of records skipped (idempotent)
     * @param int $failed Number of records that failed
     * @param array $errors List of error details
     * @param array $metadata Additional metadata
     */
    public function __construct(
        private bool $success,
        private int $total = 0,
        private int $created = 0,
        private int $updated = 0,
        private int $skipped = 0,
        private int $failed = 0,
        private array $errors = [],
        private array $metadata = [],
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

    public function getTotal(): int
    {
        return $this->total;
    }

    public function getCreated(): int
    {
        return $this->created;
    }

    public function getUpdated(): int
    {
        return $this->updated;
    }

    public function getSkipped(): int
    {
        return $this->skipped;
    }

    public function getFailed(): int
    {
        return $this->failed;
    }

    public function getProcessed(): int
    {
        return $this->created + $this->updated + $this->skipped;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'total' => $this->total,
            'created' => $this->created,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
            'failed' => $this->failed,
            'processed' => $this->getProcessed(),
            'errors' => $this->errors,
            'metadata' => $this->metadata,
        ];
    }

    public static function success(array $data = []): self
    {
        return new self(
            success: true,
            total: $data['total'] ?? 0,
            created: $data['created'] ?? 0,
            updated: $data['updated'] ?? 0,
            skipped: $data['skipped'] ?? 0,
            failed: $data['failed'] ?? 0,
            errors: $data['errors'] ?? [],
            metadata: $data['metadata'] ?? [],
        );
    }

    public static function failure(string $errorMessage, array $metadata = []): self
    {
        return new self(
            success: false,
            failed: 1,
            errors: [['message' => $errorMessage]],
            metadata: $metadata,
        );
    }
}
