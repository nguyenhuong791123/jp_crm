<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BusinessFlow;

class BusinessFlowSeeder extends Seeder
{
    public function run(): void
    {
        if (BusinessFlow::where('code', 'trial_to_enrollment')->exists()) return;

        BusinessFlow::create([
            'code' => 'trial_to_enrollment',
            'name' => '体験申込〜入会・在籍生徒登録フロー',
            'description' => '問い合わせ受付から入会完了までの業務フロー',
            'lanes' => ['保護者', '教室スタッフ', '校舎管理者', 'システム'],
            'steps' => [
                ['id' => 's1', 'label' => '問い合わせ受付（電話・Web・LINE）', 'actor' => '教室スタッフ', 'type' => 'start', 'module' => null, 'note' => null],
                ['id' => 's2', 'label' => '体験申込登録・確認メール送信', 'actor' => '教室スタッフ', 'type' => 'task', 'module' => 'enrolled_students', 'note' => null],
                ['id' => 's3', 'label' => '体験レッスン実施・出欠記録', 'actor' => '教室スタッフ', 'type' => 'task', 'module' => 'enrolled_students', 'note' => null],
                ['id' => 's4', 'label' => '体験後フォローアップ連絡', 'actor' => '教室スタッフ', 'type' => 'task', 'module' => null, 'note' => null],
                ['id' => 's5', 'label' => '入会意思確認', 'actor' => '保護者', 'type' => 'branch', 'module' => null, 'note' => null],
                ['id' => 's6', 'label' => '入会手続き・受講契約登録', 'actor' => '校舎管理者', 'type' => 'task', 'module' => 'enrolled_students', 'note' => null],
                ['id' => 's7', 'label' => '保護者情報登録・個人情報同意取得', 'actor' => '教室スタッフ', 'type' => 'task', 'module' => 'guardian_management', 'note' => null],
                ['id' => 's8', 'label' => '在籍生徒カルテ自動作成・担当講師割当', 'actor' => 'システム', 'type' => 'task', 'module' => 'enrolled_students', 'note' => null],
                ['id' => 's9', 'label' => '在籍生徒ステータスを「受講中」へ更新・入会完了通知', 'actor' => 'システム', 'type' => 'end', 'module' => null, 'note' => null],
            ],
            'is_active' => true,
            'state_version' => 1,
        ]);

        if (BusinessFlow::where('code', 'staff_account_registration')->exists()) return;

        BusinessFlow::create([
            'code' => 'staff_account_registration',
            'name' => 'スタッフアカウント登録〜権限設定フロー',
            'description' => 'アカウント登録依頼から有効化までの業務フロー',
            'lanes' => ['本部管理者', 'システム管理者', '新スタッフ', 'システム'],
            'steps' => [
                ['id' => 's1', 'label' => 'アカウント登録依頼受付', 'actor' => '本部管理者', 'type' => 'start', 'module' => null, 'note' => null],
                ['id' => 's2', 'label' => 'ユーザー招待メール送信・ロール仮設定', 'actor' => 'システム管理者', 'type' => 'task', 'module' => 'user_role_management', 'note' => null],
                ['id' => 's3', 'label' => '招待メール受信・初回パスワード設定', 'actor' => '新スタッフ', 'type' => 'task', 'module' => null, 'note' => null],
                ['id' => 's4', 'label' => '招待トークン有効期限チェック', 'actor' => 'システム', 'type' => 'branch', 'module' => null, 'note' => null],
                ['id' => 's5', 'label' => 'RBAC権限マトリクス割当・確認', 'actor' => 'システム管理者', 'type' => 'task', 'module' => 'user_role_management', 'note' => null],
                ['id' => 's6', 'label' => '初回ログイン・動作確認', 'actor' => '新スタッフ', 'type' => 'task', 'module' => null, 'note' => null],
                ['id' => 's7', 'label' => 'アカウント有効化・監査ログ記録', 'actor' => 'システム', 'type' => 'task', 'module' => 'user_role_management', 'note' => null],
                ['id' => 's8', 'label' => 'アカウント登録完了', 'actor' => 'システム管理者', 'type' => 'end', 'module' => null, 'note' => null],
            ],
            'is_active' => true,
            'state_version' => 1,
        ]);
    }
}