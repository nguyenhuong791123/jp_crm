<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (User::count() > 0) return;

        $roles = [
            ['role' => 'system_admin', 'suffix' => '01', 'last' => '山田', 'first' => '太郎', 'last_k' => 'ヤマダ', 'first_k' => 'タロウ', 'branch' => '本部'],
            ['role' => 'head_admin', 'suffix' => '02', 'last' => '鈴木', 'first' => '花子', 'last_k' => 'スズキ', 'first_k' => 'ハナコ', 'branch' => '本部'],
            ['role' => 'branch_admin', 'suffix' => '03', 'last' => '田中', 'first' => '誠', 'last_k' => 'タナカ', 'first_k' => 'マコト', 'branch' => '渋谷校'],
            ['role' => 'staff', 'suffix' => '04', 'last' => '佐藤', 'first' => '美咲', 'last_k' => 'サトウ', 'first_k' => 'ミサキ', 'branch' => '渋谷校'],
        ];

        $lastNames = ['荒木', '石川', '上田', '江口', '大野', '小川', '加藤', '木村', '黒田', '小林', '近藤', '斉藤', '島田', '下村', '高橋', '竹内', '中村', '西村', '野田', '長谷川'];
        $firstNames = ['蒼空', '莉央', '陽菜', '結衣', '葵', '悠真', '颯太', '大翔', '陸', '翔'];
        $firstNamesK = ['ソラ', 'リオ', 'ハナ', 'ユイ', 'アオイ', 'ユウマ', 'ソウタ', 'ヒロト', 'リク', 'カケル'];
        $lastNamesK = ['アラキ', 'イシカワ', 'ウエダ', 'エグチ', 'オオノ', 'オガワ', 'カトウ', 'キムラ', 'クロダ', 'コバヤシ', 'コンドウ', 'サイトウ', 'シマダ', 'シモムラ', 'タカハシ', 'タケウチ', 'ナカムラ', 'ニシムラ', 'ノダ', 'ハセガワ'];
        $branches = ['渋谷校', '自由が丘校', '吉祥寺校', '二子玉川校', '目黒校'];
        $staffRoles = ['staff', 'branch_admin', 'head_admin'];

        foreach ($roles as $r) {
            User::create([
                'user_code' => 'USR-' . str_pad((int)$r['suffix'], 5, '0', STR_PAD_LEFT),
                'last_name_kanji' => $r['last'],
                'first_name_kanji' => $r['first'],
                'last_name_kana' => $r['last_k'],
                'first_name_kana' => $r['first_k'],
                'email' => 'demo_' . $r['role'] . '@jprep.co.jp',
                'role' => $r['role'],
                'branch_id' => $r['branch'],
                'status' => 'active',
                'mfa_enabled' => false,
                'notify_email' => true,
                'notify_in_app' => true,
                'locale' => 'ja',
                'timezone' => 'Asia/Tokyo',
                'invited_at' => now()->subMonths(6),
                'first_login_at' => now()->subMonths(6),
                'last_login_at' => now()->subHours(rand(1, 72)),
                'state_version' => 1,
            ]);
        }

        // 追加スタッフ100名
        mt_srand(42);
        for ($i = 5; $i <= 100; $i++) {
            $li = ($i - 1) % count($lastNames);
            $fi = ($i - 1) % count($firstNames);
            User::create([
                'user_code' => 'USR-' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'last_name_kanji' => $lastNames[$li],
                'first_name_kanji' => $firstNames[$fi],
                'last_name_kana' => $lastNamesK[$li],
                'first_name_kana' => $firstNamesK[$fi],
                'email' => 'staff_' . $i . '@jprep.co.jp',
                'role' => $staffRoles[$i % 3],
                'branch_id' => $branches[$i % count($branches)],
                'status' => $i % 10 === 0 ? 'suspended' : ($i % 15 === 0 ? 'invited' : 'active'),
                'mfa_enabled' => $i % 3 === 0,
                'notify_email' => true,
                'notify_in_app' => true,
                'locale' => 'ja',
                'timezone' => 'Asia/Tokyo',
                'invited_at' => now()->subMonths(rand(1, 12)),
                'last_login_at' => $i % 15 !== 0 ? now()->subDays(rand(0, 30)) : null,
                'state_version' => 1,
            ]);
        }
    }
}