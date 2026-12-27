<template>
  <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
  <div v-else-if="guardian">
    <div class="d-flex align-items-start gap-3 mb-4">
      <div style="width:56px;height:56px;border-radius:50%;background:var(--color-primary);color:#fff;display:grid;place-items:center;font-size:22px;font-weight:700;flex-shrink:0;">
        {{ guardian.last_name?.toString().charAt(0) }}
      </div>
      <div style="flex:1;">
        <h1 class="page-title">{{ guardian.last_name }} {{ guardian.first_name }}</h1>
        <div style="font-size:13px;color:var(--color-text-secondary);">{{ guardian.last_name_kana }} {{ guardian.first_name_kana }} ／ {{ guardian.guardian_code }}</div>
      </div>
      <StatusBadge :label="consentLabel(String(guardian.consent_status ?? ''))" :tone="consentTone(String(guardian.consent_status ?? ''))" />
      <RouterLink :to="`/guardians/${guardian.id}/edit`" class="btn btn-secondary">編集</RouterLink>
      <button v-if="guardian.consent_status === 'registered'" class="btn btn-primary" @click="changeStatus('個人情報取扱同意を記録する')">個人情報取扱同意を記録する</button>
      <button v-if="guardian.consent_status === 'consented'" class="btn btn-secondary" @click="changeStatus('同意撤回を受け付ける')">同意撤回を受け付ける</button>
      <button v-if="guardian.consent_status === 'consented' || guardian.consent_status === 'consent_revoked'" class="btn btn-danger" @click="changeStatus('個人情報削除依頼を受け付ける')">削除依頼を受け付ける</button>
    </div>

    <!-- サマリー -->
    <div class="summary-cards mb-4">
      <div class="summary-item">
        <div class="s-label">担当生徒数</div>
        <div class="s-value">{{ guardian.students?.length ?? guardian.students_count ?? 0 }}名</div>
      </div>
      <div class="summary-item">
        <div class="s-label">個人情報同意取得日</div>
        <div class="s-value" style="font-size:13px;">{{ formatDate(guardian.consent_date) }}</div>
      </div>
      <div class="summary-item">
        <div class="s-label">同意ステータス</div>
        <div class="s-value" style="font-size:13px;"><StatusBadge :label="consentLabel(String(guardian.consent_status ?? ''))" :tone="consentTone(String(guardian.consent_status ?? ''))" /></div>
      </div>
      <div class="summary-item">
        <div class="s-label">最終更新日時</div>
        <div class="s-value" style="font-size:13px;">{{ formatDate(guardian.updated_at) }}</div>
      </div>
    </div>

    <!-- タブ -->
    <div class="crm-tabs">
      <button v-for="t in tabs" :key="t.key" :class="['tab-btn', { active: activeTab === t.key }]" @click="activeTab = t.key">{{ t.label }}</button>
    </div>

    <!-- 基本情報 -->
    <div v-if="activeTab === 'basic'" class="crm-card">
      <div class="form-section-title mb-3">基本情報</div>
      <div class="detail-section">
        <div class="detail-grid">
          <div class="detail-item"><div class="di-label">保護者コード</div><div class="di-value code-badge">{{ guardian.guardian_code }}</div></div>
          <div class="detail-item"><div class="di-label">氏名（漢字）</div><div class="di-value">{{ guardian.last_name }} {{ guardian.first_name }}</div></div>
          <div class="detail-item"><div class="di-label">氏名（フリガナ）</div><div class="di-value">{{ guardian.last_name_kana }} {{ guardian.first_name_kana }}</div></div>
          <div class="detail-item"><div class="di-label">続柄</div><div class="di-value">{{ guardian.relationship ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">担当校舎</div><div class="di-value">{{ guardian.school ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">国籍・使用言語</div><div class="di-value">{{ guardian.language ?? '-' }}</div></div>
        </div>
      </div>
      <div class="form-section-title mb-3 mt-4">連絡先情報</div>
      <div class="detail-section">
        <div class="detail-grid">
          <div class="detail-item"><div class="di-label">電話番号（主）</div><div class="di-value">{{ guardian.phone_primary ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">電話番号（副）</div><div class="di-value">{{ guardian.phone_secondary ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">メールアドレス（主）</div>
            <div class="di-value">
              <MailSendButton :email="String(guardian.email_primary ?? '')" :related-type="'Guardian'" :related-id="Number(guardian.id)" />
              {{ guardian.email_primary }}
            </div>
          </div>
          <div class="detail-item"><div class="di-label">メールアドレス（副）</div><div class="di-value">{{ guardian.email_secondary ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">住所</div><div class="di-value">{{ guardian.prefecture }}{{ guardian.address_line1 }}{{ guardian.address_line2 }}</div></div>
          <div class="detail-item"><div class="di-label">連絡方法の希望</div><div class="di-value">{{ guardian.contact_preference ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">LINE連携</div><div class="di-value">{{ guardian.line_linked ? '連携済' : '未連携' }}</div></div>
        </div>
      </div>
      <div class="form-section-title mb-3 mt-4">個人情報同意・削除依頼</div>
      <div class="detail-section">
        <div class="detail-grid">
          <div class="detail-item"><div class="di-label">同意ステータス</div><div class="di-value"><StatusBadge :label="consentLabel(String(guardian.consent_status ?? ''))" :tone="consentTone(String(guardian.consent_status ?? ''))" /></div></div>
          <div class="detail-item"><div class="di-label">同意取得方法</div><div class="di-value">{{ guardian.consent_method ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">同意取得日</div><div class="di-value">{{ formatDate(guardian.consent_date) }}</div></div>
          <div class="detail-item"><div class="di-label">削除依頼日</div><div class="di-value">{{ formatDate(guardian.deletion_requested_at) }}</div></div>
          <div class="detail-item"><div class="di-label">備考・特記事項</div><div class="di-value">{{ guardian.notes ?? '-' }}</div></div>
        </div>
      </div>
    </div>

    <!-- 担当生徒 -->
    <div v-if="activeTab === 'students'" class="crm-card">
      <div class="form-section-title mb-3">担当生徒一覧</div>
      <table class="crm-table">
        <thead><tr><th>生徒コード</th><th>生徒氏名</th><th>学年</th><th>在籍コース</th><th>担当校舎</th><th>受講ステータス</th><th>受講開始日</th></tr></thead>
        <tbody>
          <tr v-for="s in guardian.students" :key="(s as Record<string,unknown>).id" @click="router.push(`/students/${(s as Record<string,unknown>).id}`)">
            <td class="code-badge">{{ (s as Record<string,unknown>).student_code }}</td>
            <td>{{ (s as Record<string,unknown>).last_name }} {{ (s as Record<string,unknown>).first_name }}</td>
            <td>{{ (s as Record<string,unknown>).school_grade }}</td>
            <td>{{ (s as Record<string,unknown>).course }}</td>
            <td>{{ (s as Record<string,unknown>).school_branch }}</td>
            <td><StatusBadge :label="String((s as Record<string,unknown>).status ?? '')" tone="primary" /></td>
            <td>{{ formatDate((s as Record<string,unknown>).enrollment_start_date) }}</td>
          </tr>
          <tr v-if="!guardian.students?.length"><td colspan="7" class="text-center" style="color:var(--color-text-secondary);padding:1.5rem;">担当生徒がいません</td></tr>
        </tbody>
      </table>
    </div>

    <!-- 履歴タイムライン -->
    <div v-if="activeTab === 'history'" class="crm-card">
      <div class="form-section-title mb-3">操作履歴</div>
      <div class="timeline">
        <div v-for="log in guardian.audit_logs" :key="(log as Record<string,unknown>).id" class="timeline-item">
          <div class="timeline-time">{{ formatDate((log as Record<string,unknown>).created_at) }} ― {{ (log as Record<string,unknown>).user_name }}</div>
          <div class="timeline-content">{{ (log as Record<string,unknown>).action }}: {{ (log as Record<string,unknown>).target_label }}</div>
        </div>
        <div v-if="!guardian.audit_logs?.length" class="empty-state" style="padding:1rem;">
          <div class="empty-desc">操作履歴がありません</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { guardiansApi } from '@/api/guardians'
import StatusBadge from '@/components/common/StatusBadge.vue'
import MailSendButton from '@/components/common/MailSendButton.vue'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const router = useRouter()
const toast = useToastStore()
const loading = ref(false)
const guardian = ref<Record<string, unknown> | null>(null)
const activeTab = ref('basic')

const tabs = [
  { key: 'basic', label: '基本情報' },
  { key: 'students', label: '担当生徒' },
  { key: 'history', label: '操作履歴' },
]

async function load() {
  loading.value = true
  try {
    const res = await guardiansApi.get(Number(route.params.id))
    guardian.value = res.data.data
  } finally { loading.value = false }
}

async function changeStatus(action: string) {
  if (!guardian.value) return
  try {
    await guardiansApi.changeStatus(Number(guardian.value.id), action, Number(guardian.value.state_version))
    toast.success('ステータスを変更しました')
    load()
  } catch { toast.error('ステータス変更に失敗しました') }
}

function consentLabel(s: string): string {
  const m: Record<string, string> = { registered: '登録済（同意未取得）', consented: '同意済', consent_revoked: '同意撤回', deletion_requested: '削除依頼中', deleted: '削除完了' }
  return m[s] ?? s
}
function consentTone(s: string): string {
  const m: Record<string, string> = { registered: 'warning', consented: 'primary', consent_revoked: 'danger', deletion_requested: 'danger', deleted: 'neutral' }
  return m[s] ?? 'neutral'
}
function formatDate(v: unknown): string {
  if (!v) return '-'
  return String(v).split('T')[0].replace(/-/g, '/')
}

onMounted(load)
</script>
