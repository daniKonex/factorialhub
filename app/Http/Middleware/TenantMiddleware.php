<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Platform\Tenant;
use App\Services\Tenant\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tenant Middleware
 *
 * Resolves tenant from request and sets the tenant context.
 * Supports multiple resolution strategies: header, API key, session.
 */
class TenantMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->resolveTenant($request);

        if ($tenant === null) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant not found or invalid',
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 401);
        }

        if (!$tenant->isActive()) {
            return response()->json([
                'success' => false,
                'message' => "Tenant is {$tenant->status}",
                'meta' => [
                    'tenant_id' => $tenant->id,
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 403);
        }

        TenantContext::setTenant($tenant);

        // Add tenant info to request for downstream use
        $request->attributes->set('tenant', $tenant);
        $request->attributes->set('tenant_id', $tenant->id);

        return $next($request);
    }

    /**
     * Resolve tenant from the request.
     */
    private function resolveTenant(Request $request): ?Tenant
    {
        // Try header first
        $tenantId = $request->header('X-Tenant-ID');
        if ($tenantId) {
            return Tenant::where('id', $tenantId)->first();
        }

        // Try API key
        $apiKey = $request->header('X-API-Key');
        if ($apiKey) {
            return Tenant::where('api_key', $apiKey)->first();
        }

        // Try session for web requests
        if ($request->session()->has('tenant_id')) {
            return Tenant::where('id', $request->session()->get('tenant_id'))->first();
        }

        // Try JWT token claim
        if ($request->bearerToken()) {
            $tenantId = $this->extractTenantFromJwt($request->bearerToken());
            if ($tenantId) {
                return Tenant::where('id', $tenantId)->first();
            }
        }

        return null;
    }

    /**
     * Extract tenant ID from JWT token.
     */
    private function extractTenantFromJwt(string $token): ?string
    {
        try {
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return null;
            }

            $payload = json_decode(base64_decode(str_replace('_', '/', str_replace('-', '+', $parts[1]))), true);

            return $payload['tenant_id'] ?? null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
