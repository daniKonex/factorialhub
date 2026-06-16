<?php

use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\MappingController;
use App\Http\Controllers\Api\ProviderController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\TenantController;
use App\Http\Middleware\TenantMiddleware;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| FactorialHub REST API routes.
| All tenant-scoped routes require X-Tenant-ID or X-API-Key header.
|
*/

// Health check (no auth required)
Route::get('/health', function () {
    return response()->json([
        'status' => 'healthy',
        'service' => 'FactorialHub',
        'version' => '1.0.0',
        'timestamp' => now()->toIso8601String(),
    ]);
});

// Platform-level routes (super admin only)
Route::middleware(['auth:sanctum', 'can:admin'])->prefix('admin')->group(function () {
    Route::apiResource('tenants', TenantController::class);
    Route::post('tenants/{id}/regenerate-api-key', [TenantController::class, 'regenerateApiKey']);
});

// Tenant-scoped routes
Route::middleware([TenantMiddleware::class])->group(function () {

    // Provider management
    Route::get('providers/types', [ProviderController::class, 'types']);
    Route::apiResource('providers', ProviderController::class);
    Route::post('providers/{id}/test', [ProviderController::class, 'test']);

    // Entity mappings
    Route::get('mappings/transformers', [MappingController::class, 'transformers']);
    Route::post('mappings/{id}/activate', [MappingController::class, 'activate']);
    Route::post('mappings/{id}/archive', [MappingController::class, 'archive']);
    Route::post('mappings/{id}/preview', [MappingController::class, 'preview']);
    Route::apiResource('mappings', MappingController::class);

    // Sync operations
    Route::apiResource('sync/jobs', SyncController::class)->only(['index', 'show']);
    Route::post('sync/trigger', [SyncController::class, 'trigger']);
    Route::get('sync/jobs/{id}/logs', [SyncController::class, 'logs']);
    Route::post('sync/jobs/{id}/cancel', [SyncController::class, 'cancel']);
    Route::post('sync/jobs/{id}/approve-initial-load', [SyncController::class, 'approveInitialLoad']);
    Route::post('sync/jobs/{id}/reject-initial-load', [SyncController::class, 'rejectInitialLoad']);

    // Audit logs
    Route::get('audit/logs', [AuditController::class, 'index']);
    Route::get('audit/logs/{id}', [AuditController::class, 'show']);
    Route::get('audit/entity/{entityType}/{entityId}', [AuditController::class, 'byEntity']);
    Route::get('audit/event-types', [AuditController::class, 'eventTypes']);
    Route::get('audit/export', [AuditController::class, 'export']);

});

// Fallback for undefined routes
Route::fallback(function () {
    return response()->json([
        'success' => false,
        'message' => 'API endpoint not found',
        'meta' => [
            'timestamp' => now()->toIso8601String(),
        ],
    ], 404);
});
