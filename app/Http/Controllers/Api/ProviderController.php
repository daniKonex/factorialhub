<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Models\Platform\ProviderConfig;
use App\Providers\Core\FactorialProvider;
use App\Providers\Core\OdooProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Provider API Controller
 *
 * Manage provider configurations and connections.
 */
class ProviderController extends BaseApiController
{
    /**
     * List provider configurations for the current tenant.
     */
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->attributes->get('tenant_id');

        $query = ProviderConfig::where('tenant_id', $tenantId);

        if ($request->has('type')) {
            $query->where('provider_type', $request->input('type'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $configs = $query->get();

        return $this->successResponse($configs->map(function ($config) {
            return [
                'id' => $config->id,
                'provider_type' => $config->provider_type,
                'provider_name' => $config->provider_name,
                'status' => $config->status,
                'last_connected_at' => $config->last_connected_at,
                'settings' => $config->settings,
            ];
        }));
    }

    /**
     * Get available provider types.
     */
    public function types(): JsonResponse
    {
        return $this->successResponse([
            [
                'type' => 'factorial',
                'name' => 'Factorial HR',
                'description' => 'Factorial HR management platform',
                'required_credentials' => ['api_key'],
                'optional_credentials' => ['base_url'],
            ],
            [
                'type' => 'odoo',
                'name' => 'Odoo ERP',
                'description' => 'Odoo business management software',
                'required_credentials' => ['url', 'database'],
                'optional_credentials' => ['username', 'password', 'api_key'],
            ],
        ]);
    }

    /**
     * Configure a provider.
     */
    public function store(Request $request): JsonResponse
    {
        $tenantId = $request->attributes->get('tenant_id');

        $validated = $request->validate([
            'provider_type' => 'required|in:factorial,odoo',
            'provider_name' => 'required|string|max:255',
            'credentials' => 'required|array',
            'settings' => 'nullable|array',
        ]);

        // Test connection before saving
        $testResult = $this->testProviderConnection(
            $validated['provider_type'],
            $validated['credentials'],
            $validated['settings'] ?? []
        );

        if (!$testResult->isSuccess()) {
            return $this->errorResponse(
                'Failed to connect to provider: ' . $testResult->getMessage(),
                422,
                ['connection_error' => $testResult->getError()]
            );
        }

        $config = new ProviderConfig([
            'tenant_id' => $tenantId,
            'provider_type' => $validated['provider_type'],
            'provider_name' => $validated['provider_name'],
            'credentials' => $validated['credentials'],
            'settings' => $validated['settings'] ?? [],
            'status' => ProviderConfig::STATUS_ACTIVE,
            'last_connected_at' => now(),
        ]);

        $config->save();

        return $this->successResponse([
            'id' => $config->id,
            'provider_type' => $config->provider_type,
            'provider_name' => $config->provider_name,
            'status' => $config->status,
            'test_result' => $testResult->getMessage(),
        ], 'Provider configured successfully', [], 201);
    }

    /**
     * Get provider configuration.
     */
    public function show(string $id): JsonResponse
    {
        $tenantId = request()->attributes->get('tenant_id');

        $config = ProviderConfig::where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        if (!$config) {
            return $this->errorResponse('Provider configuration not found', 404);
        }

        return $this->successResponse([
            'id' => $config->id,
            'provider_type' => $config->provider_type,
            'provider_name' => $config->provider_name,
            'status' => $config->status,
            'settings' => $config->settings,
            'last_connected_at' => $config->last_connected_at,
            'last_error' => $config->last_error,
        ]);
    }

    /**
     * Update provider configuration.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $tenantId = $request->attributes->get('tenant_id');

        $config = ProviderConfig::where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        if (!$config) {
            return $this->errorResponse('Provider configuration not found', 404);
        }

        $validated = $request->validate([
            'provider_name' => 'sometimes|string|max:255',
            'credentials' => 'sometimes|array',
            'settings' => 'nullable|array',
            'status' => 'sometimes|in:active,inactive',
        ]);

        // Test connection if credentials changed
        if (isset($validated['credentials'])) {
            $testResult = $this->testProviderConnection(
                $config->provider_type,
                $validated['credentials'],
                $validated['settings'] ?? $config->settings ?? []
            );

            if (!$testResult->isSuccess()) {
                return $this->errorResponse(
                    'Failed to connect to provider: ' . $testResult->getMessage(),
                    422,
                    ['connection_error' => $testResult->getError()]
                );
            }

            $validated['last_connected_at'] = now();
            $validated['last_error'] = null;
        }

        $config->update($validated);

        return $this->successResponse([
            'id' => $config->id,
            'provider_type' => $config->provider_type,
            'provider_name' => $config->provider_name,
            'status' => $config->status,
        ], 'Provider updated successfully');
    }

    /**
     * Test provider connection.
     */
    public function test(string $id): JsonResponse
    {
        $tenantId = request()->attributes->get('tenant_id');

        $config = ProviderConfig::where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        if (!$config) {
            return $this->errorResponse('Provider configuration not found', 404);
        }

        $result = $this->testProviderConnection(
            $config->provider_type,
            $config->credentials,
            $config->settings ?? []
        );

        if ($result->isSuccess()) {
            $config->markConnected();
        } else {
            $config->markError($result->getError() ?? 'Connection failed');
        }

        return $this->successResponse([
            'success' => $result->isSuccess(),
            'message' => $result->getMessage(),
            'metadata' => $result->getMetadata(),
        ]);
    }

    /**
     * Delete provider configuration.
     */
    public function destroy(string $id): JsonResponse
    {
        $tenantId = request()->attributes->get('tenant_id');

        $config = ProviderConfig::where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        if (!$config) {
            return $this->errorResponse('Provider configuration not found', 404);
        }

        $config->delete();

        return $this->successResponse(null, 'Provider configuration deleted');
    }

    /**
     * Test connection to a provider.
     */
    private function testProviderConnection(string $type, array $credentials, array $settings)
    {
        $provider = match ($type) {
            'factorial' => new FactorialProvider(),
            'odoo' => new OdooProvider(),
            default => throw new \InvalidArgumentException("Unknown provider type: {$type}"),
        };

        $provider->configure($credentials, $settings);

        return $provider->testConnection();
    }
}
