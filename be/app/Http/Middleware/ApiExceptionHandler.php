<?php

namespace App\Http\Middleware;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ApiExceptionHandler
{
    public static function handle(\Throwable $e): \Illuminate\Http\JsonResponse
    {
        if ($e instanceof ValidationException) {
            return response()->json([
                'status' => 'error',
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => '入力内容に誤りがあります',
                    'details' => $e->errors(),
                ]
            ], 422);
        }

        if ($e instanceof ModelNotFoundException) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'NOT_FOUND', 'message' => 'データが見つかりません']
            ], 404);
        }

        if ($e instanceof \App\Exceptions\ConflictException) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'CONFLICT', 'message' => $e->getMessage()]
            ], 409);
        }

        if ($e instanceof HttpException) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'HTTP_ERROR', 'message' => $e->getMessage()]
            ], $e->getStatusCode());
        }

        // デバッグ情報は本番では非公開
        $message = config('app.debug') ? $e->getMessage() : 'サーバーエラーが発生しました';

        return response()->json([
            'status' => 'error',
            'error' => ['code' => 'INTERNAL_ERROR', 'message' => $message]
        ], 500);
    }
}