<?php

namespace App\Http\Response;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = '',
        int $status = 200,
        ?int $stateVersion = null,
        mixed $evidence = null
    ): JsonResponse {
        $response = [
            'status' => 'success',
            'data' => $data,
        ];
        if ($message) {
            $response['message'] = $message;
        }
        if ($stateVersion !== null) {
            $response['state_version'] = $stateVersion;
        }
        if ($evidence !== null) {
            $response['evidence'] = $evidence;
        }
        return response()->json($response, $status);
    }

    public static function error(
        string $message,
        int $status = 400,
        mixed $errors = null
    ): JsonResponse {
        $response = [
            'status' => 'error',
            'error' => $message,
        ];
        if ($errors !== null) {
            $response['errors'] = $errors;
        }
        return response()->json($response, $status);
    }

    public static function paginated(
        mixed $data,
        int $total,
        int $perPage,
        int $currentPage
    ): JsonResponse {
        return response()->json([
            'status' => 'success',
            'data' => $data,
            'meta' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $currentPage,
                'last_page' => (int) ceil($total / $perPage),
            ],
        ]);
    }
}