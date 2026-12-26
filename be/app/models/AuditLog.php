<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id', 'user_name', 'user_role', 'action', 'target_table',
        'target_id', 'before_data', 'after_data', 'ip_address', 'user_agent',
        'description',
    ];

    protected $casts = [
        'before_data' => 'array',
        'after_data' => 'array',
    ];

    // 監査ログは削除・更新不可
    public static function boot()
    {
        parent::boot();
        static::updating(function () {
            throw new \Exception('監査ログは更新できません');
        });
        static::deleting(function () {
            throw new \Exception('監査ログは削除できません');
        });
    }
}