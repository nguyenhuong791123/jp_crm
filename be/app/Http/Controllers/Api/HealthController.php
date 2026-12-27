<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function ready()
    {
        try {
            DB::connection()->getPdo();
            return response()->json([
                'status' => 'ok',
                'db' => 'connected',
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'db' => 'disconnected',
                'message' => 'DB接続エラー',
            ], 503);
        }
    }
}
