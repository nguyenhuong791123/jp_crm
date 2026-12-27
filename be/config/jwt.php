<?php

return [
    'secret' => env('JWT_SECRET'),
    'keys' => [
        'public'     => env('JWT_PUBLIC_KEY')  ? base64_decode(env('JWT_PUBLIC_KEY'))  : null,
        'private'    => env('JWT_PRIVATE_KEY') ? base64_decode(env('JWT_PRIVATE_KEY')) : null,
        'passphrase' => env('JWT_PASSPHRASE'),
    ],
    'ttl'              => 60,
    'refresh_ttl'      => 20160,
    'algo'             => env('JWT_ALGO', 'RS256'),
    'required_claims'  => ['iss', 'iat', 'exp', 'nbf', 'sub', 'jti'],
    'persistent_claims'=> [],
    'lock_subject'     => true,
    'leeway'           => 0,
    'blacklist_enabled'=> env('JWT_BLACKLIST_ENABLED', false),
    'blacklist_grace_period' => env('JWT_BLACKLIST_GRACE_PERIOD', 0),
    'decrypt_cookies'  => false,
    'providers'        => [
        'jwt'     => PHPOpenSourceSaver\JWTAuth\Providers\JWT\Lcobucci::class,
        'auth'    => PHPOpenSourceSaver\JWTAuth\Providers\Auth\Illuminate::class,
        'storage' => PHPOpenSourceSaver\JWTAuth\Providers\Storage\Illuminate::class,
    ],
];
