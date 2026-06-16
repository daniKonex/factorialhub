<?php

declare(strict_types=1);

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Entity Mapping Model
 *
 * Stores field-level mappings between source and target systems.
 *
 * @property string $id
 * @property string $source_type
 * @property string $target_type
 * @property string $direction
 * @property array $field_mappings
 * @property string $matching_key
 * @property array|null $matching_options
 * @property int $version
 * @property string $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class EntityMapping extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'entity_mappings';

    protected $fillable = [
        'source_type',
        'target_type',
        'direction',
        'field_mappings',
        'matching_key',
        'matching_options',
        'version',
        'status',
    ];

    protected $casts = [
        'field_mappings' => 'array',
        'matching_options' => 'array',
        'version' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public const DIRECTION_PULL = 'pull';
    public const DIRECTION_PUSH = 'push';
    public const DIRECTION_BIDIRECTIONAL = 'bidirectional';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    /**
     * Scope: Active mappings only.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope: By source and target types.
     */
    public function scopeByTypes($query, string $sourceType, string $targetType)
    {
        return $query->where('source_type', $sourceType)
            ->where('target_type', $targetType);
    }

    /**
     * Check if mapping supports pull operations.
     */
    public function supportsPull(): bool
    {
        return in_array($this->direction, [self::DIRECTION_PULL, self::DIRECTION_BIDIRECTIONAL], true);
    }

    /**
     * Check if mapping supports push operations.
     */
    public function supportsPush(): bool
    {
        return in_array($this->direction, [self::DIRECTION_PUSH, self::DIRECTION_BIDIRECTIONAL], true);
    }

    /**
     * Activate the mapping.
     */
    public function activate(): void
    {
        $this->status = self::STATUS_ACTIVE;
        $this->save();
    }

    /**
     * Increment version on update.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::updating(function ($mapping) {
            $mapping->version++;
        });
    }
}
