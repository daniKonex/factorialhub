<?php

declare(strict_types=1);

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Sync Job Model
 *
 * Tracks synchronization job execution.
 *
 * @property string $id
 * @property string $job_type
 * @property string $source_provider
 * @property string $target_provider
 * @property string|null $mapping_id
 * @property string $direction
 * @property array|null $filters
 * @property string $status
 * @property int $total_records
 * @property int $processed_records
 * @property int $created_records
 * @property int $updated_records
 * @property int $skipped_records
 * @property int $error_records
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property string|null $error_message
 * @property array|null $metadata
 * @property string $triggered_by
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class SyncJob extends Model
{
    use HasFactory;
    use HasUuids;

    protected $connection = 'tenant';

    protected $table = 'sync_jobs';

    protected $fillable = [
        'job_type',
        'source_provider',
        'target_provider',
        'mapping_id',
        'direction',
        'filters',
        'status',
        'triggered_by',
        'metadata',
    ];

    protected $casts = [
        'filters' => 'array',
        'metadata' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    public const DIRECTION_PULL = 'pull';
    public const DIRECTION_PUSH = 'push';
    public const DIRECTION_BIDIRECTIONAL = 'bidirectional';

    public const TRIGGER_USER = 'user';
    public const TRIGGER_SYSTEM = 'system';
    public const TRIGGER_SCHEDULE = 'schedule';
    public const TRIGGER_WEBHOOK = 'webhook';

    /**
     * Relationship: Sync logs for this job.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(SyncLog::class, 'sync_job_id');
    }

    /**
     * Scope: By status.
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope: Running jobs.
     */
    public function scopeRunning($query)
    {
        return $query->where('status', self::STATUS_RUNNING);
    }

    /**
     * Scope: Completed jobs.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Mark job as started.
     */
    public function markStarted(): void
    {
        $this->status = self::STATUS_RUNNING;
        $this->started_at = now();
        $this->save();
    }

    /**
     * Mark job as completed.
     */
    public function markCompleted(): void
    {
        $this->status = self::STATUS_COMPLETED;
        $this->completed_at = now();
        $this->save();
    }

    /**
     * Mark job as failed.
     */
    public function markFailed(string $errorMessage): void
    {
        $this->status = self::STATUS_FAILED;
        $this->error_message = $errorMessage;
        $this->completed_at = now();
        $this->save();
    }

    /**
     * Update progress.
     */
    public function updateProgress(int $processed, int $created = 0, int $updated = 0, int $skipped = 0, int $errors = 0): void
    {
        $this->processed_records = $processed;
        $this->created_records = $created;
        $this->updated_records = $updated;
        $this->skipped_records = $skipped;
        $this->error_records = $errors;
        $this->save();
    }

    /**
     * Get progress percentage.
     */
    public function getProgressPercentage(): int
    {
        if ($this->total_records === 0) {
            return 0;
        }

        return (int) round(($this->processed_records / $this->total_records) * 100);
    }

    /**
     * Check if job is complete.
     */
    public function isComplete(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_FAILED, self::STATUS_CANCELLED], true);
    }
}
