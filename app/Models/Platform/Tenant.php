<?php

declare(strict_types=1);

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Tenant Model
 *
 * Represents a customer tenant in the platform database.
 * Each tenant has an isolated database for data segregation.
 *
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property string $database_name
 * @property string $status
 * @property array $settings
 * @property string|null $api_key
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 */
class Tenant extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'tenants';

    protected $connection = 'platform';

    protected $fillable = [
        'name',
        'slug',
        'database_name',
        'status',
        'settings',
        'api_key',
    ];

    protected $casts = [
        'settings' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_SUSPENDED = 'suspended';

    /**
     * Get the full database name for this tenant.
     */
    public function getFullDatabaseName(): string
    {
        return $this->database_name ?? "factorialhub_tenant_{$this->id}";
    }

    /**
     * Check if the tenant is active.
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Generate a unique API key for the tenant.
     */
    public function generateApiKey(): string
    {
        $this->api_key = 'fh_' . bin2hex(random_bytes(32));
        $this->save();

        return $this->api_key;
    }

    /**
     * Get setting value by key.
     */
    public function getSetting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }

    /**
     * Set setting value.
     */
    public function setSetting(string $key, mixed $value): void
    {
        $settings = $this->settings ?? [];
        data_set($settings, $key, $value);
        $this->settings = $settings;
        $this->save();
    }
}
