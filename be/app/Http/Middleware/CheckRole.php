<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Http\Response\ApiResponse;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = auth()->user();
        if (!$user || !in_array($user->role, $roles)) {
            return ApiResponse::error('この操作を実行する権限がありません', 403);
        }
        return $next($request);
    }
}