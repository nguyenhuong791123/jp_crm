<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'システム管理者', 'email' => 'admin@jprep.co.jp', 'role' => 'system_admin', 'campus' => null],
            ['name' => '本部管理者 山田', 'email' => 'hq@jprep.co.jp', 'role' => 'hq_admin', 'campus' => null],
            ['name' => '渋谷校 校舎長 前田', 'email' => 'campus@jprep.co.jp', 'role' => 'campus_admin', 'campus' => '渋谷校'],
            ['name' => '高橋 美咲', 'email' => 'staff@jprep.co.jp', 'role' => 'staff', 'campus' => '渋谷校'],
            ['name' => '伊藤 拓也', 'email' => 'ito@jprep.co.jp', 'role' => 'staff', 'campus' => '自由が丘校'],
            ['name' => '佐々木 恵', 'email' => 'sasaki@jprep.co.jp', 'role' => 'staff', 'campus' => '吉祥寺校'],
            ['name' => '山本 健太', 'email' => 'yamamoto@jprep.co.jp', 'role' => 'staff', 'campus' => '横浜校'],
            ['name' => '渡辺 真由子', 'email' => 'watanabe@jprep.co.jp', 'role' => 'campus_admin', 'campus' => '吉祥寺校'],
        ];

        foreach ($users as $userData) {
            User::firstOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'password' => Hash::make('Demo1234!'),
                    'is_active' => true,
                    'state_version' => 1,
                ])
            );
        }
    }
}