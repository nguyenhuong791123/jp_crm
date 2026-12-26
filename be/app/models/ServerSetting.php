<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class ServerSetting extends Model
{
    protected $fillable = [
        'kind', 'name', 'host', 'port', 'protocol', 'username',
        'password_encrypted', 'from_address', 'from_name',
        'base_path', 'options', 'is_default', 'is_active', 'state_version',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'options' => 'array',
        'port' => 'integer',
    ];

    protected $hidden = ['password_encrypted'];

    public function setPasswordAttribute(string $value): void
    {
        if (!empty($value)) {
            $this->attributes['password_encrypted'] = Crypt::encryptString($value);
        }
    }

    public function getDecryptedPassword(): ?string
    {
        if (empty($this->password_encrypted)) {
            return null;
        }
        try {
            return Crypt::decryptString($this->password_encrypted);
        } catch (\Exception $e) {
            return null;
        }
    }
}