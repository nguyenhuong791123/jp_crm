<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\OptionGroup;

class OptionSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            ['code' => 'branch_user', 'name' => '所属校舎[ユーザー・ロール管理]', 'items' => ['本部', '渋谷校', '自由が丘校', 'たまプラーザ校', '中野校', '横浜校']],
            ['code' => 'role', 'name' => 'ロール[ユーザー・ロール管理]', 'items' => ['システム管理者', '本部管理者', '校舎管理者', '教室スタッフ']],
            ['code' => 'extra_permissions', 'name' => '追加権限（個別付与）[ユーザー・ロール管理]', 'items' => ['CSV出力（全校舎）', '請求データ閲覧', '個人情報削除依頼承認', 'インポートジョブ実行']],
            ['code' => 'invite_timing', 'name' => '招待メール送信タイミング[ユーザー・ロール管理]', 'items' => ['今すぐ送信する', '送信日時を指定する']],
            ['code' => 'locale', 'name' => '表示言語[ユーザー・ロール管理]', 'items' => ['日本語', 'English']],
            ['code' => 'timezone', 'name' => 'タイムゾーン[ユーザー・ロール管理]', 'items' => ['Asia/Tokyo（UTC+9）', 'UTC']],
            ['code' => 'mfa_status', 'name' => 'MFA設定[ユーザー・ロール管理]', 'items' => ['設定済', '未設定']],
            ['code' => 'gender', 'name' => '性別[在籍生徒管理]', 'items' => ['男性', '女性', '回答しない']],
            ['code' => 'school_grade', 'name' => '学年[在籍生徒管理]', 'items' => ['年少（3歳）', '年中（4歳）', '年長（5歳）', '年長（6歳）', '小学1年生', '小学2年生', '小学3年生', '小学4年生', '小学5年生', '小学6年生', '中学1年生', '中学2年生', '中学3年生', '高校1年生', '高校2年生', '高校3年生']],
            ['code' => 'school_branch_student', 'name' => '校舎[在籍生徒管理]', 'items' => ['渋谷校', '自由が丘校', '吉祥寺校', '二子玉川校', '目黒校']],
            ['code' => 'student_level', 'name' => '現在のレベル[在籍生徒管理]', 'items' => ['Level 1（CEFR A1相当）', 'Level 2（CEFR A2相当）', 'Level 3（CEFR B1相当）', 'Level 4（CEFR B1+相当）', 'Level 5（CEFR B2相当）', 'Level 6（CEFR C1相当）']],
            ['code' => 'billing_cycle', 'name' => '請求サイクル[在籍生徒管理]', 'items' => ['毎月1日', '毎月15日', '毎月末日']],
            ['code' => 'study_purpose', 'name' => '受講目的[在籍生徒管理]', 'items' => ['海外進学準備', '英検取得', 'TOEFL/IELTS対策', '4技能強化', '日常会話習得', 'バイリンガル育成', '学校の成績向上', 'その他']],
            ['code' => 'line_contact', 'name' => 'LINE連絡[在籍生徒管理]', 'items' => ['登録済', '未登録', '不要']],
            ['code' => 'prefecture', 'name' => '都道府県[在籍生徒管理、保護者管理]', 'items' => ['東京都', '神奈川県', '千葉県', '埼玉県', 'その他']],
            ['code' => 'privacy_consent', 'name' => '個人情報同意状況[在籍生徒管理]', 'items' => ['同意済', '未確認', '同意不要（移行データ）']],
            ['code' => 'guardian_relation', 'name' => '続柄[保護者管理]', 'items' => ['母', '父', '祖母', '祖父', '兄・姉', '叔母・叔父', 'その他']],
            ['code' => 'guardian_language', 'name' => '国籍・使用言語[保護者管理]', 'items' => ['日本語', '英語', '日英バイリンガル', '中国語', '韓国語', 'その他']],
            ['code' => 'contact_preference', 'name' => '連絡方法の希望[保護者管理]', 'items' => ['メール優先', '電話優先', 'LINEを希望', 'どちらでも可']],
            ['code' => 'consent_method', 'name' => '同意取得方法[保護者管理]', 'items' => ['書面（入会時同意書）', 'システム上（電子同意）', 'メール返信による同意', '口頭（要追加書面）']],
        ];

        foreach ($groups as $groupData) {
            if (OptionGroup::where('code', $groupData['code'])->exists()) continue;

            $group = OptionGroup::create([
                'code' => $groupData['code'],
                'name' => $groupData['name'],
                'is_active' => true,
                'state_version' => 1,
            ]);

            foreach ($groupData['items'] as $i => $label) {
                $group->items()->create([
                    'code' => \Illuminate\Support\Str::slug($label, '_') . '_' . $i,
                    'label' => $label,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                    'is_default' => $i === 0,
                    'state_version' => 1,
                ]);
            }
        }
    }
}