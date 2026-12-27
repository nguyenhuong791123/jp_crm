<template>
  <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
  <div v-else-if="user">
    <!-- ヘッダー -->
    <div class="d-flex align-items-start gap-3 mb-4">
      <div class="user-avatar" style="width:56px;height:56px;font-size:22px;border-radius:50%;background:var(--color-primary);color:#fff;display:grid;place-items:center;flex-shrink:0;">
        {{ user.full_name?.charAt(0) }}
      </div>
      <div style="flex:1;">
        <h1 class="page-title">{{ user.full_name }}</h1>
        <div style="font-size:13px;color:var(--color-text-secondary);">{{ user.full_name_kana }} ／ {{ user.email }}</div>
      </div>
      <StatusBadge :label="statusLabel(user.status)" :tone="statusTone(user.status)" />
      <RouterLink :to="`/users/${user.id}/edit`" class="btn btn-secondary">編集する</RouterLink>
      <button v-if="user.status === 'invited' || user.status === 'invitation_expired'" class="btn btn-primary" @click="resend">招待メールを再送する</button>
      <button v-if="user.status === 'active'" class="btn btn-danger" @click="confirmSuspend">アカウントを停止する</button>
    </div>

    <!-- サマリー -->
    <div class="summary-cards mb-4">
      <div class="summary-item">
        <div class="s-label">ロール</div>
        <div class="s-value" style="font-size:14px;">{{ roleLabel(user.role) }}</div>
      </div>
      <div class="summary-item">
        <div class="s-label">MFA設定</div>
        <div class="s-value" style="font-size:14px;">{{ user.mfa_enabled ? '設定済' : '未設定' }}</div>
      </div>
      <div class="summary-item">
        <div class="s-label">所属校舎</div>
        <div class="s-value" style="font-size:14px;">{{ user.branch_id ?? '-' }}</div>
      </div>
      <div class="summary-item">
        <div class="s-label">最終ログイン</div>
        <div class="s-value" style="font-size:13px;">{{ formatDate(user.last_login_at) }}</div>
      </div>
    </div>

    <!-- タブ -->
    <div class="crm-tabs mb-0">
      <button v-for="t in tabs" :key="t.key" :class="['tab-btn', { active: activeTab === t.key }]" @click="activeTab = t.key">{{ t.label }}</button>
    </div>

    <!-- 基本情報 -->
    <div v-if="activeTab === 'basic'" class="crm-card">
      <div class="form-section-title mb-3">基本情報</div>
      <div class="detail-section">
        <div class="detail-grid">
          <div class="detail-item"><div class="di-label">ユーザーID</div><div class="di-value code-badge">{{ user.user_code }}</div></div>
          <div class="detail-item"><div class="di-label">氏名（漢字）</div><div class="di-value">{{ user.full_name }}</div></div>
          <div class="detail-item"><div class="di-label">氏名（カナ）</div><div class="di-value">{{ user.full_name_kana }}</div></div>
          <div class="detail-item"><div class="di-label">メールアドレス</div>
            <div class="di-value">
              <MailSendButton :email="user.email" :related-type="'User'" :related-id="user.id" />
              {{ user.email }}
            </div>
          </div>
          <div class="detail-item"><div class="di-label">電話番号</div><div class="di-value">{{ user.phone ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">所属校舎</div><div class="di-value">{{ user.branch_id ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">役職</div><div class="di-value">{{ user.job_title ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">ロール</div><div class="di-value">{{ roleLabel(user.role) }}</div></div>
        </div>
      </div>
      <div class="form-section-title mb-3 mt-4">アカウント状態</div>
      <div class="detail-section">
        <div class="detail-grid">
          <div class="detail-item"><div class="di-label">ステータス</div><div class="di-value"><StatusBadge :label="statusLabel(user.status)" :tone="statusTone(user.status)" /></div></div>
          <div class="detail-item"><div class="di-label">招待日時</div><div class="di-value">{{ formatDate(user.invited_at) }}</div></div>
          <div class="detail-item"><div class="di-label">初回ログイン日時</div><div class="di-value">{{ formatDate(user.first_login_at) }}</div></div>
          <div class="detail-item"><div class="di-label">最終ログイン日時</div><div class="di-value">{{ formatDate(user.last_login_at) }}</div></div>
          <div class="detail-item"><div class="di-label">MFA設定状態</div><div class="di-value">{{ user.mfa_enabled ? '設定済' : '未設定' }}</div></div>
          <div class="detail-item"><div class="di-label">state_version</div><div class="di-value code-badge">{{ user.state_version }}</div></div>
        </div>
      </div>
    </div>

    <!-- 監査ログ -->
    <div v-if="activeTab === 'audit'" class="crm-card">
      <div class="form-section-title mb-3">監査ログ</div>
      <div class="timeline">
        <div v-for="log in user.audit_logs" :key="log.id" class="timeline-item">
          <div class="timeline-time">{{ formatDate(log.created_at) }} ― {{ log.user_name }}</div>
          <div class="timeline-content">{{ log.action }}: {{ log.target_label }}</div>
        </div>
        <div v-if="!user.audit_logs?.length" class="empty-state" style="padding:1rem;">
          <div class="empty-desc">操作履歴がありません</div>
        </div>
      </div>
    </div>

    <ConfirmModal
      :show="confirmModal.show"
      :title="confirmModal.title"
      :message="confirmModal.message"
      confirm-label="停止する"
      confirm-variant="danger"
      @confirm="doSuspend"
      @cancel="confirmModal.show = false"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { usersApi } from '@/api/users'
import StatusBadge from '@/components/common/StatusBadge.vue'
import ConfirmModal from '@/components/common/ConfirmModal.vue'
import MailSendButton from '@/components/common/MailSendButton.vue'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const router = useRouter()
const toast = useToastStore()
const loading = ref(false)
const user = ref<Record<string, unknown> | null>(null)
const activeTab = ref('basic')
const tabs = [{ key: 'basic', label: '基本情報・アカウント状態' }, { key: 'audit', label: '監査ログ' }]
const confirmModal = reactive({ show: false, title: '', message: '' })

import { reactive } from 'vue'

async function load() {
  loading.value = true
  try {
    const res = await usersApi.get(Number(route.params.id))
    const d = res.data.data
    user.value = { ...d, full_name: `${d.last_name_kanji ?? ''} ${d.first_name_kanji ?? ''}`.trim(), full_name_kana: `${d.last_name_kana ?? ''} ${d.first_name_kana ?? ''}`.trim() }
  } finally { loading.value = false }
}

function resend() {
  usersApi.resendInvite(Number(route.params.id)).then(() => toast.success('招待メールを再送しました'))
}
function confirmSuspend() {
  confirmModal.title = 'アカウント停止'
  confirmModal.message = `「${user.value?.full_name}」のアカウントを停止しますか？`
  confirmModal.show = true
}
async function doSuspend() {
  await usersApi.suspend(Number(route.params.id), Number(user.value?.state_version))
  toast.success('アカウントを停止しました')
  confirmModal.show = false
  load()
}

function statusLabel(s: string): string {
  return { invited: '招待済', active: '有効', suspended: '停止中', deleted: '削除済', invitation_expired: '招待期限切れ' }[s] ?? s
}
function statusTone(s: string): string {
  return { invited: 'warning', active: 'primary', suspended: 'danger', deleted: 'neutral', invitation_expired: 'danger' }[s] ?? 'neutral'
}
function roleLabel(r: string): string {
  return { system_admin: 'システム管理者', head_admin: '本部管理者', branch_admin: '校舎管理者', staff: '教室スタッフ' }[r] ?? r
}
function formatDate(v: unknown): string {
  if (!v) return '-'
  return String(v).split('T')[0].replace(/-/g, '/')
}

onMounted(load)
</script>
