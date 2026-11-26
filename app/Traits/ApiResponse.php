<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    /**
     * Return a success JSON response
     */
    protected function success($data = null, string $message = 'Success', int $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    /**
     * Return an error JSON response
     */
    protected function error(string $message = 'Error', int $code = 400, $errors = null): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
            'code' => $code,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        if (config('app.debug')) {
            $response['timestamp'] = now()->toIso8601String();
        }

        return response()->json($response, $code);
    }

    /**
     * Return validation error response
     */
    protected function validationError(array $errors, string $message = 'Validation failed'): JsonResponse
    {
        return $this->error($message, 422, $errors);
    }

    /**
     * Return a paginated JSON response
     */
    protected function paginated($paginator, string $message = 'Success', int $code = 200): JsonResponse
    {
        // Handle case where pagination might be disabled and $paginator is a custom object
        $isPaginated = property_exists($paginator, 'is_paginated') ? $paginator->is_paginated : true;

        $items = is_callable([$paginator, 'items']) ? $paginator->items() : (isset($paginator->items) ? $paginator->items : $paginator);

        $response = [
            'success' => true,
            'message' => $message,
            'data' => $items,
        ];

        if ($isPaginated) {
            $response['meta'] = [
                'current_page' => is_callable([$paginator, 'currentPage']) ? $paginator->currentPage() : 1,
                'last_page' => is_callable([$paginator, 'lastPage']) ? $paginator->lastPage() : 1,
                'per_page' => is_callable([$paginator, 'perPage']) ? $paginator->perPage() : count($items),
                'total' => is_callable([$paginator, 'total']) ? $paginator->total() : count($items),
                'next_page_url' => is_callable([$paginator, 'nextPageUrl']) ? $paginator->nextPageUrl() : null,
                'prev_page_url' => is_callable([$paginator, 'previousPageUrl']) ? $paginator->previousPageUrl() : null,
            ];
        }

        return response()->json($response, $code);
    }
}
