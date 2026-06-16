<?php

declare(strict_types=1);

namespace App\Models\Platform;

use App\Services\Security\CredentialEncryptionService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Provider Configuration Model
 *
 * Stores provider credentials and settings for each tenant.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $provider_type
 * @property string $provider_name
 * @property array $credentials
 * @property array|null $settings
 * @property string $status
 * @property Carbon|null $last_connected_at
 * @property string|null $last_error
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class ProviderConfig extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $connection = 'platform';

    protected $table = 'provider_configs';

    protected $fillable = [
        'tenant_id',
        'provider_type',
        'provider_name',
        'credentials',
        'settings',
        'status',
        'last_connected_at',
        'last_error',
    ];

    protected $casts = [
        'credentials' => 'encrypted:array',
        'settings' => 'array',
        'last_connected_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get masked credentials for display/logging.
     */
    public function getMaskedCredentials(): array
    {
        $service = app(CredentialEncryptionService::class);
        return $service->mask($this->credentials ?? []);
    }

    /**
     * Rotate encryption key for credentials.
     */
    public function rotateEncryption(): void
    {
        $service = app(CredentialEncryptionService::class);

        // Get current encrypted value from raw attributes
        $rawCredentials = $this->getAttributes()['credentials'] ?? null;

        if ($rawCredentials && $service->isEncrypted($rawCredentials)) {
            $decrypted = $service->decrypt($rawCredentials);
            $this->credentials = $decrypted;
            $this->save();
        }
    }

    public const PROVIDER_FACTORIAL = 'factorial';
    public const PROVIDER_ODOO = 'odoo';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_ERROR = 'error';

    /**
     * Relationship: Tenant.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    /**
     * Scope: By provider type.
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('provider_type', $type);
    }

    /**
     * Scope: Active configurations.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Mark as connected.
     */
    public function markConnected(): void
    {
        $this->last_connected_at = now();
        $this->status = self::STATUS_ACTIVE;
        $this->last_error = null;
        $this->save();
    }

    /**
     * Mark as error.
     */
    public function markError(string $errorMessage): void
    {
        $this->status = self::STATUS_ERROR;
        $this->last_error = $errorMessage;
        $this->save();
    }

    /**
     * Get a credential value.
     */
    public function getCredential(string $key, mixed $default = null): mixed
    {
        return $this->credentials[$key] ?? $default;
    }

    /**
     * Set a credential value.
     */
    public function setCredential(string $key, mixed $value): void
    {
        $credentials = $this->credentials ?? [];
        $credentials[$key] = $value;
        $this->credentials = $credentials;
        $this->save();
    }

    /**
     * Get a setting value.
     */
    public function getSetting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }

    /**
     * Set a setting value.
     */
    public function setSetting(string $key, mixed $value): void
    {
        $settings = $this->settings ?? [];
        data_set($settings, $key, $value);
        $this->settings = $settings;
        $this->save();
    }
}
