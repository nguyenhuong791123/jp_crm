<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // APIレスポンスはHTMLではないため frame-ancestors のみ設定する
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'none'");
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        // 認証後の個人情報レスポンス
        if ($request->is('api/*')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');
            $response->headers->set('Pragma', 'no-cache');
        }

        // HTTPS 接続時のみ HSTS を付与（http://localhost では付与しない）
        $isHttps = $request->header('X-Forwarded-Proto') === 'https'
            || $request->getScheme() === 'https';
        if ($isHttps) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
