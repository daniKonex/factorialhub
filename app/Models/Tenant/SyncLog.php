<?php

declare(strict_types=1);

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Sync Log Model
 *
 * Detailed log of individual entity synchronization operations.
 *
 * @property string $id
 * @property string $sync_job_id
 * @property string $entity_type
 * @property string $source_id
 * @property string|null $target_id
 * @property string $operation
 * @property string $status
 * @property string $fingerprint
 * @property array|null $source_data
 * @property array|null $transformed_data
 * @property array|null $target_data
 * @property string|null $error_message
 * @property array|null $error_details
 * @property Carbon $processed_at
 */
class SyncLog extends Model
{
    use HasFactory;
    use HasUuids;

    protected $connection = 'tenant';

    protected $table = 'sync_logs';

    public $timestamps = false;

    protected $fillable = [
        'sync_job_id',
        'entity_type',
        'source_id',
        'target_id',
        'operation',
        'status',
        'fingerprint',
        'source_data',
        'transformed_data',
        'target_data',
        'error_message',
        'error_details',
        'processed_at',
    ];

    protected $casts = [
        'source_data' => 'array',
        'transformed_data' => 'array',
        'target_data' => 'array',
        'error_details' => 'array',
        'processed_at' => 'datetime',
    ];

    public const OPERATION_CREATE = 'create';
    public const OPERATION_UPDATE = 'update';
    public const OPERATION_SKIP = 'skip';
    public const OPERATION_ERROR = 'error';
    public const OPERATION_DELETE = 'delete';

    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_SKIPPED = 'skipped';
    public const STATUS_CONFLICT = 'conflict';

    /**
     * Relationship: Parent sync job.
     */
    public function syncJob(): BelongsTo
    {
        return $this->belongsTo(SyncJob::class, 'sync_job_id');
    }

    /**
     * Scope: By sync job.
     */
    public function scopeByJob($query, string $jobId)
    {
        return $query->where('sync_job_id', $jobId);
    }

    /**
     * Scope: By entity.
     */
    public function scopeByEntity($query, string $entityType, string $sourceId)
    {
        return $query->where('entity_type', $entityType)
            ->where('source_id', $sourceId);
    }

    /**
     * Scope: By fingerprint.
     */
    public function scopeByFingerprint($query, string $fingerprint)
    {
        return $query->where('fingerprint', $fingerprint);
    }

    /**
     * Scope: Successful operations.
     */
    public function scopeSuccessful($query)
    {
        return $query->where('status', self::STATUS_SUCCESS);
    }

    /**
     * Scope: Failed operations.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    /**
     * Check if this log represents a successful operation.
     */
    public function isSuccessful(): bool
    {
        return $this->status === self::STATUS_SUCCESS;
    }

    /**
     * Check if this log represents a skipped operation (idempotent dedup).
     */
    public function isSkipped(): bool
    {
        return $this->status === self::STATUS_SKIPPED;
    }

    /**
     * Get a summary of the operation.
     */
    public function getSummary(): array
    {
        return [
            'id' => $this->id,
            'entity_type' => $this->entity_type,
            'source_id' => $this->source_id,
            'target_id' => $this->target_id,
            'operation' => $this->operation,
            'status' => $this->status,
            'processed_at' => $this->processed_at->toIso8601String(),
            'has_error' => $this->error_message !== null,
        ];
    }
}
