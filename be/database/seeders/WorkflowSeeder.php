<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Workflow;
use App\Models\WorkflowState;
use App\Models\WorkflowTransition;

class WorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedUserWorkflow();
        $this->seedStudentWorkflow();
        $this->seedGuardianWorkflow();
    }

    private function seedUserWorkflow(): void
    {
        if (Workflow::where('code', 'user_workflow')->exists()) return;

        $wf = Workflow::create([
            'code' => 'user_workflow',
            'name' => 'ユーザーアカウント管理ワークフロー',
            'module' => 'user_role_management',
            'is_active' => true,
            'state_version' => 1,
        ]);

        $states = [
            ['code' => 'invited', 'label' => '招待済', 'tone' => 'warning', 'kind' => 'start', 'sort_order' => 1],
            ['code' => 'active', 'label' => '有効', 'tone' => 'primary', 'kind' => 'normal', 'sort_order' => 2],
            ['code' => 'suspended', 'label' => '停止中', 'tone' => 'danger', 'kind' => 'normal', 'sort_order' => 3],
            ['code' => 'deleted', 'label' => '削除済', 'tone' => 'neutral', 'kind' => 'end', 'sort_order' => 4],
            ['code' => 'invitation_expired', 'label' => '招待期限切れ', 'tone' => 'danger', 'kind' => 'exception', 'sort_order' => 5],
        ];
        foreach ($states as $s) $wf->states()->create($s);

        $transitions = [
            ['from_state' => 'invited', 'to_state' => 'active', 'action' => '初回ログイン完了', 'actor_role' => 'staff', 'condition' => '招待トークンが72時間以内かつパスワード強度を満たす'],
            ['from_state' => 'invited', 'to_state' => 'invitation_expired', 'action' => '招待期限切れ（自動）', 'actor_role' => 'system', 'condition' => '招待から72時間経過かつ未ログイン'],
            ['from_state' => 'invitation_expired', 'to_state' => 'invited', 'action' => '招待メールを再送する', 'actor_role' => 'system_admin', 'condition' => null],
            ['from_state' => 'active', 'to_state' => 'suspended', 'action' => 'アカウントを停止する', 'actor_role' => 'system_admin', 'condition' => '最終管理者は停止不可'],
            ['from_state' => 'suspended', 'to_state' => 'active', 'action' => 'アカウントを再有効化する', 'actor_role' => 'system_admin', 'condition' => null],
            ['from_state' => 'suspended', 'to_state' => 'deleted', 'action' => 'アカウントを削除する', 'actor_role' => 'system_admin', 'condition' => '最終管理者は削除不可'],
        ];
        foreach ($transitions as $t) $wf->transitions()->create($t);
    }

    private function seedStudentWorkflow(): void
    {
        if (Workflow::where('code', 'student_workflow')->exists()) return;

        $wf = Workflow::create([
            'code' => 'student_workflow',
            'name' => '在籍生徒ステータスワークフロー',
            'module' => 'enrolled_students',
            'is_active' => true,
            'state_version' => 1,
        ]);

        $states = [
            ['code' => 'trial_applied', 'label' => '体験申込', 'tone' => 'neutral', 'kind' => 'start', 'sort_order' => 1],
            ['code' => 'trial_done', 'label' => '体験済', 'tone' => 'warning', 'kind' => 'normal', 'sort_order' => 2],
            ['code' => 'enrolled', 'label' => '入会', 'tone' => 'primary', 'kind' => 'normal', 'sort_order' => 3],
            ['code' => 'active', 'label' => '受講中', 'tone' => 'primary', 'kind' => 'normal', 'sort_order' => 4],
            ['code' => 'graduated', 'label' => '卒業', 'tone' => 'success', 'kind' => 'end', 'sort_order' => 5],
            ['code' => 'suspended', 'label' => '休会', 'tone' => 'warning', 'kind' => 'exception', 'sort_order' => 6],
            ['code' => 'withdrawn', 'label' => '退会', 'tone' => 'danger', 'kind' => 'exception', 'sort_order' => 7],
        ];
        foreach ($states as $s) $wf->states()->create($s);

        $transitions = [
            ['from_state' => 'trial_applied', 'to_state' => 'trial_done', 'action' => '体験レッスン実施・出欠記録', 'actor_role' => 'staff', 'condition' => null],
            ['from_state' => 'trial_done', 'to_state' => 'enrolled', 'action' => '入会手続きを確定する', 'actor_role' => 'branch_admin', 'condition' => '受講契約・月謝設定・保護者同意が完了していること'],
            ['from_state' => 'trial_done', 'to_state' => 'withdrawn', 'action' => '入会見送りとしてクローズする', 'actor_role' => 'staff', 'condition' => null],
            ['from_state' => 'enrolled', 'to_state' => 'active', 'action' => '受講開始日を迎えて受講中へ移行（自動）', 'actor_role' => 'system', 'condition' => '受講開始日当日に自動遷移'],
            ['from_state' => 'active', 'to_state' => 'suspended', 'action' => '休会申請を受け付ける', 'actor_role' => 'branch_admin', 'condition' => '保護者からの休会依頼を受理した場合'],
            ['from_state' => 'suspended', 'to_state' => 'active', 'action' => '休会を解除して受講再開する', 'actor_role' => 'branch_admin', 'condition' => null],
            ['from_state' => 'active', 'to_state' => 'graduated', 'action' => '修了・卒業処理を行う', 'actor_role' => 'branch_admin', 'condition' => '全カリキュラム修了または年度修了'],
            ['from_state' => 'active', 'to_state' => 'withdrawn', 'action' => '退会処理を行う', 'actor_role' => 'branch_admin', 'condition' => '保護者からの退会届を受理'],
            ['from_state' => 'suspended', 'to_state' => 'withdrawn', 'action' => '休会から退会へ切り替える', 'actor_role' => 'branch_admin', 'condition' => null],
        ];
        foreach ($transitions as $t) $wf->transitions()->create($t);
    }

    private function seedGuardianWorkflow(): void
    {
        if (Workflow::where('code', 'guardian_workflow')->exists()) return;

        $wf = Workflow::create([
            'code' => 'guardian_workflow',
            'name' => '保護者情報・同意管理ワークフロー',
            'module' => 'guardian_management',
            'is_active' => true,
            'state_version' => 1,
        ]);

        $states = [
            ['code' => 'registered', 'label' => '登録済（同意未取得）', 'tone' => 'warning', 'kind' => 'start', 'sort_order' => 1],
            ['code' => 'consented', 'label' => '同意済', 'tone' => 'primary', 'kind' => 'normal', 'sort_order' => 2],
            ['code' => 'deletion_requested', 'label' => '削除依頼中', 'tone' => 'danger', 'kind' => 'normal', 'sort_order' => 3],
            ['code' => 'deleted', 'label' => '削除完了', 'tone' => 'neutral', 'kind' => 'end', 'sort_order' => 4],
            ['code' => 'consent_revoked', 'label' => '同意撤回', 'tone' => 'danger', 'kind' => 'exception', 'sort_order' => 5],
        ];
        foreach ($states as $s) $wf->states()->create($s);

        $transitions = [
            ['from_state' => 'registered', 'to_state' => 'consented', 'action' => '個人情報取扱同意を記録する', 'actor_role' => 'staff', 'condition' => '保護者から書面またはシステム上で同意を取得した場合'],
            ['from_state' => 'consented', 'to_state' => 'consent_revoked', 'action' => '同意撤回を受け付ける', 'actor_role' => 'branch_admin', 'condition' => '保護者から同意撤回の申し出を受けた場合'],
            ['from_state' => 'consent_revoked', 'to_state' => 'deletion_requested', 'action' => '個人情報削除依頼を受け付ける', 'actor_role' => 'branch_admin', 'condition' => null],
            ['from_state' => 'consented', 'to_state' => 'deletion_requested', 'action' => '個人情報削除依頼を受け付ける', 'actor_role' => 'branch_admin', 'condition' => null],
            ['from_state' => 'deletion_requested', 'to_state' => 'deleted', 'action' => '個人情報削除を実行・完了する', 'actor_role' => 'system_admin', 'condition' => '法令上の保存義務期間を確認後'],
        ];
        foreach ($transitions as $t) $wf->transitions()->create($t);
    }
}