<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    /**
     * テスト用の Bearer トークンを付与する。
     * GoogleAuthGuard が期待するキャッシュキーに事前にユーザーIDをセットする。
     * トークン文字列は "demo_token_{user_id}" 形式を想定する。
     */
    protected function withToken(string $token): static
    {
        if (str_starts_with($token, 'demo_token_')) {
            $cacheKey = 'demo_token:' . hash('sha256', $token);
            // "demo_token_" の後の数字を user_id として解釈する
            $suffix = substr($token, strlen('demo_token_'));
            $userId = ctype_digit($suffix) ? (int)$suffix : 0;
            if ($userId > 0) {
                Cache::put($cacheKey, $userId, now()->addHours(8));
            }
        }
        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }
}
