<template>
  <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
  <div v-else-if="student">
    <!-- ヘッダー -->
    <div class="d-flex align-items-start gap-3 mb-4">
      <div style="width:56px;height:56px;border-radius:50%;background:var(--color-primary);color:#fff;display:grid;place-items:center;font-size:22px;font-weight:700;flex-shrink:0;">
        {{ student.last_name?.charAt(0) }}
      </div>
      <div style="flex:1;">
        <h1 class="page-title">{{ student.last_name }} {{ student.first_name }}</h1>
        <div style="font-size:13px;color:var(--color-text-secondary);">{{ student.last_name_kana }} {{ student.first_name_kana }} ／ {{ student.student_code }}</div>
      </div>
      <StatusBadge :label="statusLabel(String(student.status ?? ''))" :tone="statusTone(String(student.status ?? ''))" />
      <RouterLink :to="`/students/${student.id}/edit`" class="btn btn-primary">編集</RouterLink>
      <button v-if="student.status === 'active'" class="btn btn-secondary" @click="changeStatus('休会申請を受け付ける')">休会申請</button>
      <button v-if="student.status === 'active' || student.status === 'suspended'" class="btn btn-danger" @click="changeStatus('退会処理を行う')">退会処理</button>
    </div>

    <!-- サマリー -->
    <div class="summary-cards mb-4">
      <div class="summary-item">
        <div class="s-label">出席率（今年度）</div>
        <div class="s-value">{{ student.attendance_rate ?? '-' }}%</div>
      </div>
      <div class="summary-item">
        <div class="s-label">月謝</div>
        <div class="s-value" style="font-size:16px;">¥{{ Number(student.monthly_fee ?? 0).toLocaleString() }}</div>
      </div>
      <div class="summary-item">
        <div class="s-label">コース</div>
        <div class="s-value" style="font-size:13px;">{{ student.course ?? '-' }}</div>
      </div>
      <div class="summary-item">
        <div class="s-label">担当講師</div>
        <div class="s-value" style="font-size:13px;">
          {{ student.primary_instructor ? `${(student.primary_instructor as Record<string,unknown>).last_name_kanji} ${(student.primary_instructor as Record<string,unknown>).first_name_kanji}` : '-' }}
        </div>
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
          <div class="detail-item"><div class="di-label">生徒番号</div><div class="di-value code-badge">{{ student.student_code }}</div></div>
          <div class="detail-item"><div class="di-label">氏名（漢字）</div><div class="di-value">{{ student.last_name }} {{ student.first_name }}</div></div>
          <div class="detail-item"><div class="di-label">氏名（フリガナ）</div><div class="di-value">{{ student.last_name_kana }} {{ student.first_name_kana }}</div></div>
          <div class="detail-item"><div class="di-label">氏名（ローマ字）</div><div class="di-value">{{ student.last_name_roman }} {{ student.first_name_roman }}</div></div>
          <div class="detail-item"><div class="di-label">生年月日</div><div class="di-value">{{ formatDate(student.date_of_birth) }}</div></div>
          <div class="detail-item"><div class="di-label">性別</div><div class="di-value">{{ student.gender ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">学年</div><div class="di-value">{{ student.school_grade }}</div></div>
          <div class="detail-item"><div class="di-label">在籍学校名</div><div class="di-value">{{ student.attending_school ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">ステータス</div><div class="di-value"><StatusBadge :label="statusLabel(String(student.status ?? ''))" :tone="statusTone(String(student.status ?? ''))" /></div></div>
          <div class="detail-item"><div class="di-label">旧システムID（v2）</div><div class="di-value">{{ student.legacy_id_v2 ?? '-' }}</div></div>
        </div>
      </div>
      <div class="form-section-title mb-3 mt-4">受講情報</div>
      <div class="detail-section">
        <div class="detail-grid">
          <div class="detail-item"><div class="di-label">コース</div><div class="di-value">{{ student.course }}</div></div>
          <div class="detail-item"><div class="di-label">クラス</div><div class="di-value">{{ student.class_id ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">校舎</div><div class="di-value">{{ student.school_branch }}</div></div>
          <div class="detail-item"><div class="di-label">担当講師</div><div class="di-value">{{ student.primary_instructor ? `${(student.primary_instructor as Record<string,unknown>).last_name_kanji}` : '-' }}</div></div>
          <div class="detail-item"><div class="di-label">受講開始日</div><div class="di-value">{{ formatDate(student.enrollment_start_date) }}</div></div>
          <div class="detail-item"><div class="di-label">月謝</div><div class="di-value">¥{{ Number(student.monthly_fee ?? 0).toLocaleString() }}</div></div>
          <div class="detail-item"><div class="di-label">請求サイクル</div><div class="di-value">{{ student.billing_cycle ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">現在のレベル</div><div class="di-value">{{ student.current_level ?? '-' }}</div></div>
        </div>
      </div>
      <div class="form-section-title mb-3 mt-4">保護者・連絡先</div>
      <div class="detail-section">
        <div class="detail-grid">
          <div class="detail-item"><div class="di-label">保護者氏名</div><div class="di-value">{{ student.guardian_name }}</div></div>
          <div class="detail-item"><div class="di-label">続柄</div><div class="di-value">{{ student.guardian_relation ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">電話番号（主）</div><div class="di-value">{{ student.phone_primary }}</div></div>
          <div class="detail-item"><div class="di-label">メールアドレス</div>
            <div class="di-value">
              <MailSendButton :email="String(student.guardian_email ?? '')" :related-type="'Student'" :related-id="Number(student.id)" />
              {{ student.guardian_email }}
            </div>
          </div>
          <div class="detail-item"><div class="di-label">住所</div><div class="di-value">{{ student.prefecture }}{{ student.address_line1 }}{{ student.address_line2 }}</div></div>
          <div class="detail-item"><div class="di-label">個人情報同意</div><div class="di-value">{{ student.privacy_consent_status }}</div></div>
        </div>
      </div>
    </div>

    <!-- コース変遷履歴 -->
    <div v-if="activeTab === 'transitions'" class="crm-card">
      <div class="form-section-title mb-3">コース変遷履歴</div>
      <table class="crm-table">
        <thead><tr>
          <th>変遷番号</th><th>変遷日</th><th>変遷前コース</th><th>変遷後コース</th><th>理由</th><th>処理者</th>
        </tr></thead>
        <tbody>
          <tr v-for="t in student.course_transitions" :key="(t as Record<string,unknown>).id">
            <td class="code-badge">{{ (t as Record<string,unknown>).transition_number }}</td>
            <td>{{ formatDate((t as Record<string,unknown>).transition_date) }}</td>
            <td>{{ (t as Record<string,unknown>).from_course ?? '-' }}</td>
            <td>{{ (t as Record<string,unknown>).to_course ?? '-' }}</td>
            <td>{{ (t as Record<string,unknown>).reason ?? '-' }}</td>
            <td>{{ (t as Record<string,unknown>).processed_by ?? '-' }}</td>
          </tr>
          <tr v-if="!student.course_transitions?.length"><td colspan="6" class="text-center" style="color:var(--color-text-secondary);padding:1.5rem;">変遷履歴がありません</td></tr>
        </tbody>
      </table>
    </div>

    <!-- 成績推移 -->
    <div v-if="activeTab === 'scores'" class="crm-card">
      <div class="form-section-title mb-3">成績推移（直近テスト結果）</div>
      <table class="crm-table">
        <thead><tr><th>テスト名</th><th>実施日</th><th>得点</th><th>満点</th><th>偏差値</th><th>評価コメント</th></tr></thead>
        <tbody>
          <tr v-for="s in student.test_scores" :key="(s as Record<string,unknown>).id">
            <td>{{ (s as Record<string,unknown>).test_name }}</td>
            <td>{{ formatDate((s as Record<string,unknown>).test_date) }}</td>
            <td style="font-weight:700;">{{ (s as Record<string,unknown>).score }}</td>
            <td>{{ (s as Record<string,unknown>).max_score }}</td>
            <td>{{ (s as Record<string,unknown>).deviation_score ?? '-' }}</td>
            <td>{{ (s as Record<string,unknown>).comment ?? '-' }}</td>
          </tr>
          <tr v-if="!student.test_scores?.length"><td colspan="6" class="text-center" style="color:var(--color-text-secondary);padding:1.5rem;">成績データがありません</td></tr>
        </tbody>
      </table>
    </div>

    <!-- 出欠状況 -->
    <div v-if="activeTab === 'attendance'" class="crm-card">
      <div class="form-section-title mb-3">出欠状況（直近レッスン）</div>
      <table class="crm-table">
        <thead><tr><th>レッスン日</th><th>レッスン名</th><th>出欠</th><th>欠席理由</th><th>振替日</th></tr></thead>
        <tbody>
          <tr v-for="a in student.attendances" :key="(a as Record<string,unknown>).id">
            <td>{{ formatDate((a as Record<string,unknown>).lesson_date) }}</td>
            <td>{{ (a as Record<string,unknown>).lesson_name }}</td>
            <td>
              <StatusBadge :label="(a as Record<string,unknown>).status === 'present' ? '出席' : '欠席'" :tone="(a as Record<string,unknown>).status === 'present' ? 'success' : 'danger'" />
            </td>
            <td>{{ (a as Record<string,unknown>).absence_reason ?? '-' }}</td>
            <td>{{ formatDate((a as Record<string,unknown>).makeup_date) }}</td>
          </tr>
          <tr v-if="!student.attendances?.length"><td colspan="5" class="text-center" style="color:var(--color-text-secondary);padding:1.5rem;">出欠データがありません</td></tr>
        </tbody>
      </table>
    </div>

    <!-- 履歴タイムライン -->
    <div v-if="activeTab === 'history'" class="crm-card">
      <div class="form-section-title mb-3">操作履歴</div>
      <div class="timeline">
        <div v-for="log in student.audit_logs" :key="(log as Record<string,unknown>).id" class="timeline-item">
          <div class="timeline-time">{{ formatDate((log as Record<string,unknown>).created_at) }} ― {{ (log as Record<string,unknown>).user_name }}</div>
          <div class="timeline-content">{{ (log as Record<string,unknown>).action }}: {{ (log as Record<string,unknown>).target_label }}</div>
        </div>
        <div v-if="!student.audit_logs?.length" class="empty-state" style="padding:1rem;">
          <div class="empty-desc">操作履歴がありません</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { studentsApi } from '@/api/students'
import StatusBadge from '@/components/common/StatusBadge.vue'
import MailSendButton from '@/components/common/MailSendButton.vue'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const toast = useToastStore()
const loading = ref(false)
const student = ref<Record<string, unknown> | null>(null)
const activeTab = ref('basic')

const tabs = [
  { key: 'basic', label: '基本情報' },
  { key: 'transitions', label: 'コース変遷履歴' },
  { key: 'scores', label: '成績推移' },
  { key: 'attendance', label: '出欠状況' },
  { key: 'history', label: '操作履歴' },
]

async function load() {
  loading.value = true
  try {
    const res = await studentsApi.get(Number(route.params.id))
    student.value = res.data.data
  } finally { loading.value = false }
}

async function changeStatus(action: string) {
  if (!student.value) return
  try {
    await studentsApi.changeStatus(Number(student.value.id), action, Number(student.value.state_version))
    toast.success('ステータスを変更しました')
    load()
  } catch {
    toast.error('ステータス変更に失敗しました')
  }
}

function statusLabel(s: string): string {
  const m: Record<string, string> = { trial_applied: '体験申込', trial_done: '体験済', enrolled: '入会', active: '受講中', graduated: '卒業', suspended: '休会', withdrawn: '退会' }
  return m[s] ?? s
}
function statusTone(s: string): string {
  const m: Record<string, string> = { trial_applied: 'neutral', trial_done: 'warning', enrolled: 'primary', active: 'primary', graduated: 'success', suspended: 'warning', withdrawn: 'danger' }
  return m[s] ?? 'neutral'
}
function formatDate(v: unknown): string {
  if (!v) return '-'
  return String(v).split('T')[0].replace(/-/g, '/')
}

onMounted(load)
</script>
