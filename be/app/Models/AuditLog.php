<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'user_name',
        'ip_address',
        'user_agent',
        'action',
        'target_table',
        'target_id',
        'before_data',
        'after_data',
        'created_at',
    ];

    protected $casts = [
        'before_data' => 'array',
        'after_data' => 'array',
        'created_at' => 'datetime',
    ];

    public static function record(
        string $action,
        string $table,
        mixed $targetId,
        mixed $before = null,
        mixed $after = null
    ): void {
        $user = auth()->user();
        static::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'ip_address' => request()->ip(),
            'user_agent' => substr(request()->userAgent() ?? '', 0, 500),
            'action' => $action,
            'target_table' => $table,
            'target_id' => (string) $targetId,
            'before_data' => $before,
            'after_data' => $after,
            'created_at' => now(),
        ]);
    }
}
