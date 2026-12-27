<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ServerSetting;

class ServerSettingSeeder extends Seeder
{
    public function run(): void
    {
        if (!ServerSetting::where('kind', 'mail')->exists()) {
            $s = ServerSetting::create([
                'kind' => 'mail',
                'name' => 'Mailpit（開発用SMTPサーバー）',
                'host' => env('MAIL_HOST', 'mailpit'),
                'port' => (int) env('MAIL_PORT', 1025),
                'protocol' => 'none',
                'username' => '',
                'from_address' => env('MAIL_FROM_ADDRESS', 'noreply@jprep.co.jp'),
                'from_name' => 'J PREP CRM',
                'is_default' => true,
                'is_active' => true,
                'state_version' => 1,
            ]);
        }

        if (!ServerSetting::where('kind', 'file')->exists()) {
            $s = ServerSetting::create([
                'kind' => 'file',
                'name' => 'SFTPファイルサーバー（開発用）',
                'host' => env('SFTP_HOST', 'sftp'),
                'port' => (int) env('SFTP_PORT', 22),
                'protocol' => 'sftp',
                'username' => env('SFTP_USER', 'app'),
                'base_path' => env('SFTP_BASE_PATH', '/upload'),
                'is_default' => true,
                'is_active' => true,
                'state_version' => 1,
            ]);
            if ($pw = env('SFTP_PASSWORD', 'app_pass')) {
                $s->password = $pw;
                $s->save();
            }
        }
    }
}