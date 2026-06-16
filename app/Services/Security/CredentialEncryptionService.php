<?php

declare(strict_types=1);

namespace App\Services\Security;

use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;

/**
 * Credential Encryption Service
 *
 * Handles encryption and decryption of provider credentials.
 * Uses Laravel's built-in encryption with AES-256-GCM.
 */
class CredentialEncryptionService
{
    /**
     * Encrypt credentials array.
     *
     * @param array<string, string> $credentials
     * @return string Encrypted JSON string
     */
    public function encrypt(array $credentials): string
    {
        if (empty($credentials)) {
            throw new InvalidArgumentException('Cannot encrypt empty credentials');
        }

        // Remove any null or empty values
        $cleaned = array_filter($credentials, fn ($value) => $value !== null && $value !== '');

        // Add metadata for versioning and detection
        $payload = [
            'v' => 1, // Version
            'data' => $cleaned,
            'ts' => now()->toIso8601String(),
        ];

        return Crypt::encryptString(json_encode($payload));
    }

    /**
     * Decrypt credentials string.
     *
     * @param string $encrypted
     * @return array<string, string> Decrypted credentials
     */
    public function decrypt(string $encrypted): array
    {
        if (empty($encrypted)) {
            return [];
        }

        try {
            $decrypted = Crypt::decryptString($encrypted);
            $payload = json_decode($decrypted, true);

            if (!is_array($payload)) {
                throw new InvalidArgumentException('Invalid encrypted payload structure');
            }

            // Handle versioned payload
            if (isset($payload['v']) && isset($payload['data'])) {
                return $payload['data'];
            }

            // Handle legacy unversioned payload (for migration)
            return $payload;
        } catch (\Exception $e) {
            throw new InvalidArgumentException(
                'Failed to decrypt credentials: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /**
     * Mask credentials for display/logging.
     *
     * @param array<string, string> $credentials
     * @return array<string, string> Masked credentials
     */
    public function mask(array $credentials): array
    {
        $masked = [];
        foreach ($credentials as $key => $value) {
            $masked[$key] = $this->maskValue($key, $value);
        }
        return $masked;
    }

    /**
     * Check if a string appears to be encrypted.
     */
    public function isEncrypted(?string $value): bool
    {
        if (empty($value)) {
            return false;
        }

        // Laravel encrypted strings typically start with base64 encoded payload
        // that includes a hash and encrypted data separated by '--'
        return str_contains($value, 'eyJpdiI6') || // Base64 encoded JSON starts with {"iv":
               (strlen($value) > 100 && preg_match('/^[A-Za-z0-9+=\/]+$/', $value));
    }

    /**
     * Rotate encryption key by re-encrypting with current key.
     *
     * @param string $encrypted Old encrypted value
     * @return string New encrypted value
     */
    public function rotate(string $encrypted): string
    {
        $decrypted = $this->decrypt($encrypted);
        return $this->encrypt($decrypted);
    }

    /**
     * Mask a single credential value.
     */
    private function maskValue(string $key, string $value): string
    {
        $sensitiveKeys = ['api_key', 'password', 'token', 'secret', 'private_key'];
        $lowerKey = strtolower($key);

        foreach ($sensitiveKeys as $sensitive) {
            if (str_contains($lowerKey, $sensitive)) {
                $length = strlen($value);
                if ($length <= 8) {
                    return str_repeat('*', $length);
                }
                return substr($value, 0, 4) . str_repeat('*', $length - 8) . substr($value, -4);
            }
        }

        return $value;
    }
}
