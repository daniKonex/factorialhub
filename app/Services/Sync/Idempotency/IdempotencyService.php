<?php

declare(strict_types=1);

namespace App\Services\Sync\Idempotency;

use App\Models\Tenant\EntityMapping;
use App\Models\Tenant\SyncLog;
use Illuminate\Support\Facades\Cache;

/**
 * Idempotency Service
 *
 * Ensures sync operations are idempotent by generating and checking
 * deterministic fingerprints for each entity operation.
 */
class IdempotencyService
{
    /**
     * Generate a deterministic fingerprint for an entity operation.
     */
    public function generateFingerprint(
        array $sourceEntity,
        string $sourceProvider,
        string $targetProvider,
        ?EntityMapping $mapping = null
    ): string {
        // Build fingerprint components
        $components = [
            'source_id' => $sourceEntity['id'] ?? null,
            'source_provider' => $sourceProvider,
            'target_provider' => $targetProvider,
            'entity_type' => $mapping?->source_type ?? 'unknown',
            'mapping_version' => $mapping?->version ?? 0,
        ];

        // Add content hash (excluding volatile fields)
        $content = $this->extractContentForHash($sourceEntity);
        $components['content_hash'] = $this->calculateContentHash($content);

        // Generate deterministic hash
        $fingerprint = hash('sha256', json_encode($components));

        return $fingerprint;
    }

    /**
     * Check if a fingerprint has already been processed.
     */
    public function isProcessed(string $fingerprint): bool
    {
        // Check database first
        $existing = SyncLog::where('fingerprint', $fingerprint)
            ->whereIn('status', [SyncLog::STATUS_SUCCESS, SyncLog::STATUS_SKIPPED])
            ->first();

        if ($existing) {
            return true;
        }

        // Check cache for faster lookup
        return Cache::has("fingerprint:{$fingerprint}");
    }

    /**
     * Mark a fingerprint as processed.
     */
    public function markProcessed(string $fingerprint, ?int $ttl = null): void
    {
        $ttl = $ttl ?? config('sync.idempotency.ttl', 86400 * 30); // 30 days default
        Cache::put("fingerprint:{$fingerprint}", true, $ttl);
    }

    /**
     * Calculate content hash for an entity.
     */
    public function calculateContentHash(array $data): string
    {
        // Normalize and sort keys for consistent hashing
        $normalized = $this->normalizeData($data);

        return hash('sha256', json_encode($normalized));
    }

    /**
     * Extract content for hash calculation.
     * Excludes volatile fields like timestamps.
     */
    private function extractContentForHash(array $entity): array
    {
        // Fields to exclude from content hash
        $excluded = [
            'created_at',
            'updated_at',
            'deleted_at',
            'last_synced_at',
            'sync_version',
            'metadata',
        ];

        $content = [];
        foreach ($entity as $key => $value) {
            if (!in_array($key, $excluded, true)) {
                $content[$key] = $value;
            }
        }

        return $content;
    }

    /**
     * Normalize data for consistent hashing.
     */
    private function normalizeData(array $data): array
    {
        // Sort keys recursively
        ksort($data);

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->normalizeData($value);
            }
        }

        return $data;
    }

    /**
     * Detect if entity has meaningful changes vs. metadata-only changes.
     */
    public function hasMeaningfulChanges(array $previousEntity, array $currentEntity): bool
    {
        $previousHash = $this->calculateContentHash(
            $this->extractContentForHash($previousEntity)
        );
        $currentHash = $this->calculateContentHash(
            $this->extractContentForHash($currentEntity)
        );

        return $previousHash !== $currentHash;
    }

    /**
     * Clear processed fingerprints (useful for testing or cache busting).
     */
    public function clearFingerprint(string $fingerprint): void
    {
        Cache::forget("fingerprint:{$fingerprint}");
    }

    /**
     * Get fingerprint metadata for debugging.
     */
    public function getFingerprintMetadata(string $fingerprint): ?array
    {
        $log = SyncLog::where('fingerprint', $fingerprint)->first();

        if (!$log) {
            return null;
        }

        return [
            'fingerprint' => $fingerprint,
            'status' => $log->status,
            'processed_at' => $log->processed_at->toIso8601String(),
            'sync_job_id' => $log->sync_job_id,
            'entity_type' => $log->entity_type,
            'source_id' => $log->source_id,
            'target_id' => $log->target_id,
        ];
    }
}
