<?php

declare(strict_types=1);

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Audit Log Model
 *
 * Immutable audit trail for all significant operations.
 * Append-only, no updates or deletes allowed.
 *
 * @property string $id
 * @property string $event_type
 * @property string|null $entity_type
 * @property string|null $entity_id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $action
 * @property array|null $payload
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $correlation_id
 * @property Carbon $created_at
 */
class AuditLog extends Model
{
    use HasFactory;
    use HasUuids;

    protected $connection = 'tenant';

    protected $table = 'audit_logs';

    public $timestamps = false;

    protected $fillable = [
        'event_type',
        'entity_type',
        'entity_id',
        'actor_type',
        'actor_id',
        'action',
        'payload',
        'ip_address',
        'user_agent',
        'correlation_id',
        'created_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'created_at' => 'datetime',
    ];

    public const EVENT_ENTITY_CREATED = 'entity_created';
    public const EVENT_ENTITY_UPDATED = 'entity_updated';
    public const EVENT_ENTITY_DELETED = 'entity_deleted';
    public const EVENT_SYNC_STARTED = 'sync_started';
    public const EVENT_SYNC_COMPLETED = 'sync_completed';
    public const EVENT_AUTH_LOGIN = 'auth_login';
    public const EVENT_AUTH_LOGOUT = 'auth_logout';

    public const ACTOR_USER = 'user';
    public const ACTOR_SYSTEM = 'system';
    public const ACTOR_API_KEY = 'api_key';
    public const ACTOR_SYNC_JOB = 'sync_job';

    public const ACTION_CREATE = 'create';
    public const ACTION_UPDATE = 'update';
    public const ACTION_DELETE = 'delete';
    public const ACTION_SYNC = 'sync';
    public const ACTION_LOGIN = 'login';
    public const ACTION_LOGOUT = 'logout';
    public const ACTION_VIEW = 'view';

    /**
     * Boot the model.
     */
    protected static function boot(): void
    {
        parent::boot();

        // Prevent updates to audit logs (immutable)
        static::updating(function () {
            return false;
        });

        // Prevent deletes from audit logs (immutable)
        static::deleting(function () {
            return false;
        });

        // Set created_at if not provided
        static::creating(function ($model) {
            if (empty($model->created_at)) {
                $model->created_at = now();
            }
        });
    }

    /**
     * Scope: By entity.
     */
    public function scopeByEntity($query, string $entityType, string $entityId)
    {
        return $query->where('entity_type', $entityType)
            ->where('entity_id', $entityId);
    }

    /**
     * Scope: By actor.
     */
    public function scopeByActor($query, string $actorType, string $actorId)
    {
        return $query->where('actor_type', $actorType)
            ->where('actor_id', $actorId);
    }

    /**
     * Scope: By event type.
     */
    public function scopeByEvent($query, string $eventType)
    {
        return $query->where('event_type', $eventType);
    }

    /**
     * Scope: By correlation ID.
     */
    public function scopeByCorrelation($query, string $correlationId)
    {
        return $query->where('correlation_id', $correlationId);
    }

    /**
     * Scope: Date range.
     */
    public function scopeDateRange($query, Carbon $from, Carbon $to)
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }

    /**
     * Get a summary of the audit event.
     */
    public function getSummary(): array
    {
        return [
            'id' => $this->id,
            'event_type' => $this->event_type,
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'actor_type' => $this->actor_type,
            'action' => $this->action,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    /**
     * Get the before data from payload.
     */
    public function getBeforeData(): ?array
    {
        return $this->payload['before'] ?? null;
    }

    /**
     * Get the after data from payload.
     */
    public function getAfterData(): ?array
    {
        return $this->payload['after'] ?? null;
    }
}
