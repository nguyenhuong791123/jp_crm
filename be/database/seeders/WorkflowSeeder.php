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
        $workflows = [
            [
                'code' => 'wf_enrollment',
                'name' => '受講契約ワークフロー',
                'module' => 'enrollment',
                'states' => [
                    ['code' => 'trial', 'label' => '体験申込', 'tone' => 'neutral', 'kind' => 'start', 'sort_order' => 1],
                    ['code' => 'trial_done', 'label' => '体験済', 'tone' => 'primary', 'kind' => 'normal', 'sort_order' => 2],
                    ['code' => 'applying', 'label' => '入塾手続き中', 'tone' => 'warning', 'kind' => 'normal', 'sort_order' => 3],
                    ['code' => 'active', 'label' => '受講中', 'tone' => 'success', 'kind' => 'normal', 'sort_order' => 4],
                    ['code' => 'suspended', 'label' => '休会', 'tone' => 'warning', 'kind' => 'exception', 'sort_order' => 5],
                    ['code' => 'graduated', 'label' => '卒業', 'tone' => 'success', 'kind' => 'end', 'sort_order' => 6],
                    ['code' => 'withdrawn', 'label' => '退会', 'tone' => 'danger', 'kind' => 'exception', 'sort_order' => 7],
                ],
                'transitions' => [
                    ['from_state' => 'trial', 'to_state' => 'trial_done', 'action' => '体験授業を記録する', 'actor_role' => 'staff', 'condition_rule' => null],
                    ['from_state' => 'trial_done', 'to_state' => 'applying', 'action' => '入会手続きを開始する', 'actor_role' => 'staff', 'condition_rule' => null],
                    ['from_state' => 'applying', 'to_state' => 'active', 'action' => '校舎長が承認する', 'actor_role' => 'campus_admin', 'condition_rule' => '特別条件なし'],
                    ['from_state' => 'applying', 'to_state' => 'active', 'action' => '本部が最終承認する', 'actor_role' => 'hq_admin', 'condition_rule' => '特別条件（割引等）あり'],
                    ['from_state' => 'active', 'to_state' => 'suspended', 'action' => '休会申請を承認する', 'actor_role' => 'campus_admin', 'condition_rule' => null],
                    ['from_state' => 'suspended', 'to_state' => 'active', 'action' => '受講を再開する', 'actor_role' => 'campus_admin', 'condition_rule' => null],
                    ['from_state' => 'active', 'to_state' => 'graduated', 'action' => '卒業処理を確定する', 'actor_role' => 'campus_admin', 'condition_rule' => null],
                    ['from_state' => 'active', 'to_state' => 'withdrawn', 'action' => '退会申請を承認する', 'actor_role' => 'campus_admin', 'condition_rule' => null],
                    ['from_state' => 'suspended', 'to_state' => 'withdrawn', 'action' => '休会から退会に変更する', 'actor_role' => 'campus_admin', 'condition_rule' => null],
                    ['from_state' => 'trial_done', 'to_state' => 'withdrawn', 'action' => '体験後不入会としてクローズする', 'actor_role' => 'staff', 'condition_rule' => null],
                ],
            ],
            [
                'code' => 'wf_inquiry',
                'name' => '問い合わせ対応ワークフロー',
                'module' => 'inquiry',
                'states' => [
                    ['code' => 'open', 'label' => '未対応', 'tone' => 'neutral', 'kind' => 'start', 'sort_order' => 1],
                    ['code' => 'in_progress', 'label' => '対応中', 'tone' => 'primary', 'kind' => 'normal', 'sort_order' => 2],
                    ['code' => 'escalated', 'label' => '校舎長・上長確認中', 'tone' => 'warning', 'kind' => 'normal', 'sort_order' => 3],
                    ['code' => 'closed', 'label' => '完了', 'tone' => 'success', 'kind' => 'end', 'sort_order' => 4],
                ],
                'transitions' => [
                    ['from_state' => 'open', 'to_state' => 'in_progress', 'action' => '対応を開始する', 'actor_role' => 'staff', 'condition_rule' => null],
                    ['from_state' => 'in_progress', 'to_state' => 'escalated', 'action' => '上長にエスカレーションする', 'actor_role' => 'staff', 'condition_rule' => null],
                    ['from_state' => 'escalated', 'to_state' => 'in_progress', 'action' => 'エスカレーション解除', 'actor_role' => 'campus_admin', 'condition_rule' => null],
                    ['from_state' => 'in_progress', 'to_state' => 'closed', 'action' => '対応を完了する', 'actor_role' => 'staff', 'condition_rule' => null],
                    ['from_state' => 'escalated', 'to_state' => 'closed', 'action' => '校舎長確認後に完了する', 'actor_role' => 'campus_admin', 'condition_rule' => null],
                ],
            ],
            [
                'code' => 'wf_billing',
                'name' => '月謝請求ワークフロー',
                'module' => 'billing',
                'states' => [
                    ['code' => 'draft', 'label' => '作成中', 'tone' => 'neutral', 'kind' => 'start', 'sort_order' => 1],
                    ['code' => 'issued', 'label' => '発行済', 'tone' => 'primary', 'kind' => 'normal', 'sort_order' => 2],
                    ['code' => 'partial', 'label' => '一部入金', 'tone' => 'warning', 'kind' => 'normal', 'sort_order' => 3],
                    ['code' => 'paid', 'label' => '入金完了', 'tone' => 'success', 'kind' => 'end', 'sort_order' => 4],
                    ['code' => 'overdue', 'label' => '期日超過', 'tone' => 'danger', 'kind' => 'exception', 'sort_order' => 5],
                ],
                'transitions' => [
                    ['from_state' => 'draft', 'to_state' => 'issued', 'action' => '請求を確定・発行する', 'actor_role' => 'hq_admin', 'condition_rule' => null],
                    ['from_state' => 'issued', 'to_state' => 'partial', 'action' => '一部入金を消込処理する', 'actor_role' => 'staff', 'condition_rule' => null],
                    ['from_state' => 'issued', 'to_state' => 'paid', 'action' => '全額入金を消込処理する', 'actor_role' => 'staff', 'condition_rule' => null],
                    ['from_state' => 'partial', 'to_state' => 'paid', 'action' => '残額入金を消込処理する', 'actor_role' => 'staff', 'condition_rule' => null],
                    ['from_state' => 'issued', 'to_state' => 'overdue', 'action' => '支払期日超過を検知する（自動）', 'actor_role' => 'system', 'condition_rule' => null],
                    ['from_state' => 'partial', 'to_state' => 'overdue', 'action' => '支払期日超過を検知する（自動）', 'actor_role' => 'system', 'condition_rule' => null],
                    ['from_state' => 'overdue', 'to_state' => 'paid', 'action' => '期日超過後の入金を消込処理する', 'actor_role' => 'staff', 'condition_rule' => null],
                ],
            ],
            [
                'code' => 'wf_reenroll',
                'name' => '再入塾申請ワークフロー',
                'module' => 'reenroll',
                'states' => [
                    ['code' => 'applying', 'label' => '申請中', 'tone' => 'neutral', 'kind' => 'start', 'sort_order' => 1],
                    ['code' => 'campus_approved', 'label' => '校舎長承認済み', 'tone' => 'primary', 'kind' => 'normal', 'sort_order' => 2],
                    ['code' => 'hq_approved', 'label' => '本部承認済み', 'tone' => 'primary', 'kind' => 'normal', 'sort_order' => 3],
                    ['code' => 'restarted', 'label' => '契約再開済み', 'tone' => 'success', 'kind' => 'end', 'sort_order' => 4],
                    ['code' => 'withdrawn', 'label' => '取り下げ', 'tone' => 'danger', 'kind' => 'exception', 'sort_order' => 5],
                ],
                'transitions' => [
                    ['from_state' => 'applying', 'to_state' => 'campus_approved', 'action' => '校舎長が受入れを承認する', 'actor_role' => 'campus_admin', 'condition_rule' => null],
                    ['from_state' => 'campus_approved', 'to_state' => 'hq_approved', 'action' => '本部が最終承認する', 'actor_role' => 'hq_admin', 'condition_rule' => null],
                    ['from_state' => 'campus_approved', 'to_state' => 'restarted', 'action' => '受講契約を再開する', 'actor_role' => 'staff', 'condition_rule' => null],
                    ['from_state' => 'hq_approved', 'to_state' => 'restarted', 'action' => '本部承認後に受講契約を再開する', 'actor_role' => 'staff', 'condition_rule' => null],
                    ['from_state' => 'applying', 'to_state' => 'withdrawn', 'action' => '申請を取り下げる', 'actor_role' => 'staff', 'condition_rule' => null],
                    ['from_state' => 'campus_approved', 'to_state' => 'withdrawn', 'action' => '承認後に取り下げる', 'actor_role' => 'campus_admin', 'condition_rule' => null],
                ],
            ],
        ];

        foreach ($workflows as $wfData) {
            $workflow = Workflow::firstOrCreate(
                ['code' => $wfData['code']],
                ['name' => $wfData['name'], 'module' => $wfData['module'], 'is_active' => true, 'state_version' => 1]
            );

            if (WorkflowState::where('workflow_id', $workflow->id)->doesntExist()) {
                foreach ($wfData['states'] as $state) {
                    WorkflowState::create(array_merge($state, ['workflow_id' => $workflow->id]));
                }
                foreach ($wfData['transitions'] as $transition) {
                    WorkflowTransition::create(array_merge($transition, ['workflow_id' => $workflow->id]));
                }
            }
        }
    }
}
