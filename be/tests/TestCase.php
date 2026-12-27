<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use App\Models\User;

abstract class TestCase extends BaseTestCase
{
    /**
     * テスト用の Bearer トークンを付与する。
     * GoogleAuthMiddleware は APP_ENV=testing の時のみ
     * "demo_token_{user_id}" 形式を受け付ける。
     */
    protected function withToken(string $token): static
    {
        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }
}
