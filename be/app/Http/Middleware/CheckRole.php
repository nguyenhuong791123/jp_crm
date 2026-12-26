<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = auth()->user();

        if (!$user || !in_array($user->role, $roles)) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'FORBIDDEN', 'message' => 'この操作を行う権限がありません']
            ], 403);
        }

        return $next($request);
    }
}