<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;

class User extends Model implements Authenticatable
{
    use HasFactory, AuthenticatableTrait;

    protected $fillable = [
        'user_code',
        'google_id',
        'last_name_kanji',
        'first_name_kanji',
        'last_name_kana',
        'first_name_kana',
        'email',
        'phone',
        'role',
        'branch_id',
        'job_title',
        'department',
        'status',
        'mfa_enabled',
        'last_login_at',
        'invited_at',
        'invited_by',
        'invitation_token',
        'invitation_expires_at',
        'first_login_at',
        'login_failure_count',
        'account_locked',
        'extra_permissions',
        'notify_email',
        'notify_in_app',
        'locale',
        'timezone',
        'admin_note',
        'avatar_url',
        'state_version',
    ];

    protected $casts = [
        'mfa_enabled' => 'boolean',
        'notify_email' => 'boolean',
        'notify_in_app' => 'boolean',
        'account_locked' => 'boolean',
        'extra_permissions' => 'array',
        'last_login_at' => 'datetime',
        'invited_at' => 'datetime',
        'invitation_expires_at' => 'datetime',
        'first_login_at' => 'datetime',
    ];

    protected $hidden = ['password', 'invitation_token', 'google_id'];

    public function getFullNameAttribute(): string
    {
        return $this->last_name_kanji . ' ' . $this->first_name_kanji;
    }

    public function getFullNameKanaAttribute(): string
    {
        return $this->last_name_kana . ' ' . $this->first_name_kana;
    }

    public function invitedByUser()
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}