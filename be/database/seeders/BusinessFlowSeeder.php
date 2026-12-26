<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BusinessFlow;

class BusinessFlowSeeder extends Seeder
{
    public function run(): void
    {
        $flows = [
            [
                'code' => 'bf_trial_enrollment',
                'name' => '体験・入塾フロー',
                'description' => '見込み顧客が体験申込から受講開始までのフロー',
                'lanes' => ['保護者', '教室スタッフ', '校舎管理者（校舎長）', '本部管理者', 'システム'],
                'steps' => [
                    ['id' => 's1', 'label' => '問い合わせ受付', 'actor' => '教室スタッフ', 'type' => 'start', 'module' => 'inquiry', 'note' => '電話・メール・Webフォーム'],
                    ['id' => 's2', 'label' => '問い合わせ登録', 'actor' => '教室スタッフ', 'type' => 'task', 'module' => 'inquiry', 'note' => '対応区分「入塾・体験相談」'],
                    ['id' => 's3', 'label' => '体験日程調整', 'actor' => '教室スタッフ', 'type' => 'task', 'module' => 'enrollment', 'note' => null],
                    ['id' => 's4', 'label' => '体験申込仮登録', 'actor' => '教室スタッフ', 'type' => 'task', 'module' => 'enrollment', 'note' => 'ステータス：体験申込'],
                    ['id' => 's5', 'label' => '体験授業実施', 'actor' => '教室スタッフ', 'type' => 'task', 'module' => 'attendance', 'note' => '出欠記録・所見入力'],
                    ['id' => 's6', 'label' => '入会希望確認', 'actor' => '保護者', 'type' => 'task', 'module' => null, 'note' => null],
                    ['id' => 's7', 'label' => '入塾手続き更新', 'actor' => '教室スタッフ', 'type' => 'task', 'module' => 'enrollment', 'note' => 'ステータス：入塾手続き中'],
                    ['id' => 's8', 'label' => '特別条件確認', 'actor' => '教室スタッフ', 'type' => 'branch', 'module' => 'enrollment', 'note' => null],
                    ['id' => 's9', 'label' => '校舎長承認', 'actor' => '校舎管理者（校舎長）', 'type' => 'task', 'module' => 'enrollment', 'note' => null],
                    ['id' => 's10', 'label' => '本部最終承認', 'actor' => '本部管理者', 'type' => 'task', 'module' => 'enrollment', 'note' => '特別条件・割引適用の場合'],
                    ['id' => 's11', 'label' => '受講確定・自動更新', 'actor' => 'システム', 'type' => 'task', 'module' => 'enrollment', 'note' => 'ステータス：受講中'],
                    ['id' => 's12', 'label' => '請求書発行', 'actor' => '教室スタッフ', 'type' => 'task', 'module' => 'billing', 'note' => '入塾金・初月授業料'],
                    ['id' => 's13', 'label' => '入塾完了通知', 'actor' => 'システム', 'type' => 'end', 'module' => null, 'note' => '保護者へメール送信'],
                ],
            ],
            [
                'code' => 'bf_monthly_billing',
                'name' => '月次教務・請求フロー',
                'description' => '月次の出欠・請求・入金消込業務フロー',
                'lanes' => ['教室スタッフ（講師）', '校舎管理者', '本部管理者（経理）', 'システム'],
                'steps' => [
                    ['id' => 's1', 'label' => '出欠記録最終入力', 'actor' => '教室スタッフ（講師）', 'type' => 'start', 'module' => 'attendance', 'note' => '月末締め'],
                    ['id' => 's2', 'label' => '未入力確認', 'actor' => 'システム', 'type' => 'task', 'module' => 'attendance', 'note' => 'アラート表示'],
                    ['id' => 's3', 'label' => '保護者フォロー記録', 'actor' => '校舎管理者', 'type' => 'task', 'module' => 'inquiry', 'note' => null],
                    ['id' => 's4', 'label' => '請求書一括作成', 'actor' => '教室スタッフ（講師）', 'type' => 'task', 'module' => 'billing', 'note' => 'コース別・生徒別'],
                    ['id' => 's5', 'label' => '校舎別確認・承認', 'actor' => '校舎管理者', 'type' => 'task', 'module' => 'billing', 'note' => null],
                    ['id' => 's6', 'label' => '本部経理承認・発行', 'actor' => '本部管理者（経理）', 'type' => 'task', 'module' => 'billing', 'note' => null],
                    ['id' => 's7', 'label' => '請求書発行・メール送信', 'actor' => 'システム', 'type' => 'task', 'module' => 'billing', 'note' => 'Amazon SES連携'],
                    ['id' => 's8', 'label' => '入金確認', 'actor' => '教室スタッフ（講師）', 'type' => 'task', 'module' => 'billing', 'note' => null],
                    ['id' => 's9', 'label' => '入金消込処理', 'actor' => '教室スタッフ（講師）', 'type' => 'task', 'module' => 'billing', 'note' => null],
                    ['id' => 's10', 'label' => '未納確認・督促', 'actor' => '校舎管理者', 'type' => 'task', 'module' => 'billing', 'note' => null],
                    ['id' => 's11', 'label' => '月次業務完了', 'actor' => '校舎管理者', 'type' => 'end', 'module' => null, 'note' => null],
                ],
            ],
        ];

        foreach ($flows as $data) {
            BusinessFlow::firstOrCreate(
                ['code' => $data['code']],
                array_merge($data, ['is_active' => true, 'state_version' => 1])
            );
        }
    }
}