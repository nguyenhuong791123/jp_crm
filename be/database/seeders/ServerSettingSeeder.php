<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ServerSetting;

class ServerSettingSeeder extends Seeder
{
    public function run(): void
    {
        if (!ServerSetting::where('kind', 'mail')->exists()) {
            $setting = ServerSetting::create([
                'kind' => 'mail',
                'name' => 'Mailpit (開発用)',
                'host' => env('MAIL_HOST', 'mailpit'),
                'port' => (int) env('MAIL_PORT', 1025),
                'protocol' => 'none',
                'username' => null,
                'from_address' => env('MAIL_FROM_ADDRESS', 'noreply@jprep.co.jp'),
                'from_name' => env('MAIL_FROM_NAME', 'J PREP 新CRMシステム'),
                'is_default' => true,
                'is_active' => true,
                'state_version' => 1,
            ]);
        }

        if (!ServerSetting::where('kind', 'file')->exists()) {
            ServerSetting::create([
                'kind' => 'file',
                'name' => 'MinIO (開発用)',
                'host' => env('MINIO_ENDPOINT', 'http://minio:9000'),
                'port' => 9000,
                'protocol' => 's3',
                'username' => env('MINIO_KEY', 'minioadmin'),
                'base_path' => env('MINIO_BUCKET', 'jprep-files'),
                'options' => ['region' => 'us-east-1', 'use_path_style_endpoint' => true],
                'is_default' => true,
                'is_active' => true,
                'state_version' => 1,
            ]);
        }
    }
}