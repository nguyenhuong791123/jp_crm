<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class ServerSetting extends Model
{
    protected $table = 'server_settings';

    protected $fillable = [
        'kind',
        'name',
        'host',
        'port',
        'protocol',
        'username',
        'password_encrypted',
        'from_address',
        'from_name',
        'base_path',
        'options',
        'is_default',
        'is_active',
        'state_version',
    ];

    protected $casts = [
        'options' => 'array',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'password_encrypted',
    ];

    public function setPasswordAttribute(string $value): void
    {
        $key = env('SETTING_ENCRYPT_KEY', 'encrypt-key-32chars-for-settings');
        $this->attributes['password_encrypted'] = base64_encode(
            openssl_encrypt($value, 'AES-256-CBC', $key, 0, substr($key, 0, 16))
        );
    }

    public function getDecryptedPassword(): ?string
    {
        if (!$this->password_encrypted) return null;
        $key = env('SETTING_ENCRYPT_KEY', 'encrypt-key-32chars-for-settings');
        $decrypted = openssl_decrypt(
            base64_decode($this->password_encrypted),
            'AES-256-CBC',
            $key,
            0,
            substr($key, 0, 16)
        );
        return $decrypted ?: null;
    }
}
