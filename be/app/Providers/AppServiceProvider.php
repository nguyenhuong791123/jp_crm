<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // 本番環境ではデバッグ情報を隠す
        if (!config('app.debug')) {
            DB::connection()->disableQueryLog();
        }
    }
}