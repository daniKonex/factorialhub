<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Base API Controller
 *
 * Provides standardized response formatting for all API endpoints.
 */
abstract class BaseApiController extends Controller
{
    /**
     * Return a standardized success response.
     */
    protected function successResponse(mixed $data, ?string $message = null, array $meta = []): JsonResponse
    {
        $response = [
            'success' => true,
            'data' => $data,
            'meta' => array_merge($this->getBaseMeta(), $meta),
        ];

        if ($message !== null) {
            $response['message'] = $message;
        }

        return response()->json($response);
    }

    /**
     * Return a standardized error response.
     */
    protected function errorResponse(string $message, int $code = 400, ?array $errors = null, array $meta = []): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
            'meta' => array_merge($this->getBaseMeta(), $meta),
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    /**
     * Return a paginated success response.
     */
    protected function paginatedResponse(mixed $data, array $pagination, ?string $message = null): JsonResponse
    {
        return $this->successResponse($data, $message, [
            'pagination' => $pagination,
        ]);
    }

    /**
     * Get base metadata for all responses.
     */
    private function getBaseMeta(): array
    {
        return [
            'tenant_id' => request()->attributes->get('tenant_id'),
            'timestamp' => now()->toIso8601String(),
            'request_id' => uniqid('req_', true),
        ];
    }
}
