<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'campus_id',
        'is_active', 'login_attempts', 'locked_until', 'last_login_at',
        'state_version',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'locked_until' => 'datetime',
        'last_login_at' => 'datetime',
        'email_verified_at' => 'datetime',
    ];

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'role' => $this->role,
            'name' => $this->name,
        ];
    }

    public function isLocked(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    public function canAccess(string $permission): bool
    {
        $rolePermissions = [
            'system_admin' => ['*'],
            'hq_manager' => ['read', 'write', 'approve', 'export'],
            'campus_manager' => ['read', 'write', 'approve_campus', 'export'],
            'staff' => ['read', 'write_limited'],
        ];

        $perms = $rolePermissions[$this->role] ?? [];

        return in_array('*', $perms) || in_array($permission, $perms);
    }
}