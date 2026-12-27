<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/health/live',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->api(prepend: [
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
        $middleware->alias([
            'auth.google' => \App\Http\Middleware\GoogleAuthMiddleware::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'UNAUTHENTICATED', 'message' => '認証が必要です'],
            ], 401);
        });
        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, Request $request) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'FORBIDDEN', 'message' => '権限がありません'],
            ], 403);
        });
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, Request $request) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'バリデーションエラー', 'details' => $e->errors()],
            ], 422);
        });
        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, Request $request) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'NOT_FOUND', 'message' => 'リソースが見つかりません'],
            ], 404);
        });
        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                $debug = config('app.debug');
                return response()->json([
                    'status' => 'error',
                    'error' => [
                        'code' => 'INTERNAL_ERROR',
                        'message' => $debug ? $e->getMessage() : 'サーバーエラーが発生しました',
                    ],
                ], 500);
            }
        });
    })
    ->create();