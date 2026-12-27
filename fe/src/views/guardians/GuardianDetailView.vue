<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-3">
      <button class="btn btn-secondary btn-sm" @click="$router.push('/guardians')">← 一覧に戻る</button>
      <h1 class="page-title">保護者詳細</h1>
      <div class="ms-auto">
        <router-link :to="`/guardians/${guardian?.id}/edit`" class="btn btn-secondary btn-sm">編集</router-link>
      </div>
    </div>

    <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
    <div v-else-if="!guardian" class="empty-state"><div class="empty-title">保護者が見つかりません</div></div>
    <div v-else>
      <div class="summary-cards mb-4">
        <div class="summary-item">
          <div class="s-label">保護者コード</div>
          <div class="s-value" style="font-size:14px;"><span class="code-badge">{{ guardian.guardian_code }}</span></div>
        </div>
        <div class="summary-item">
          <div class="s-label">同意ステータス</div>
          <div class="s-value"><CellRenderer type="status" :value="guardian.consent_status" /></div>
        </div>
        <div class="summary-item">
          <div class="s-label">担当校舎</div>
          <div class="s-value">{{ guardian.school ?? '-' }}</div>
        </div>
        <div class="summary-item">
          <div class="s-label">担当生徒数</div>
          <div class="s-value">{{ guardian.students?.length ?? 0 }}名</div>
        </div>
      </div>

      <div class="crm-tabs">
        <button v-for="tab in tabs" :key="tab.key" :class="['tab-btn', { active: activeTab === tab.key }]" @click="activeTab = tab.key">{{ tab.label }}</button>
      </div>

      <div v-if="activeTab === 'basic'" class="crm-card mb-3">
        <div class="detail-section">
          <div class="form-section-title">基本情報</div>
          <div class="detail-grid">
            <div class="detail-item"><div class="di-label">氏名</div><div class="di-value">{{ guardian.last_name }} {{ guardian.first_name }}</div></div>
            <div class="detail-item"><div class="di-label">フリガナ</div><div class="di-value">{{ guardian.last_name_kana }} {{ guardian.first_name_kana }}</div></div>
            <div class="detail-item"><div class="di-label">続柄</div><div class="di-value">{{ guardian.relationship ?? '-' }}</div></div>
            <div class="detail-item"><div class="di-label">担当校舎</div><div class="di-value">{{ guardian.school ?? '-' }}</div></div>
            <div class="detail-item"><div class="di-label">電話番号（主）</div><div class="di-value">{{ guardian.phone_primary }}</div></div>
            <div class="detail-item"><div class="di-label">メールアドレス（主）</div><div class="di-value">{{ guardian.email_primary }}</div></div>
            <div class="detail-item"><div class="di-label">連絡方法の希望</div><div class="di-value">{{ guardian.contact_preference ?? '-' }}</div></div>
            <div class="detail-item"><div class="di-label">LINE連携</div><div class="di-value">{{ guardian.line_linked ? '連携済' : '未連携' }}</div></div>
          </div>
        </div>
        <div class="detail-section">
          <div class="form-section-title">住所</div>
          <div class="detail-grid">
            <div class="detail-item"><div class="di-label">郵便番号</div><div class="di-value">{{ guardian.postal_code ?? '-' }}</div></div>
            <div class="detail-item"><div class="di-label">都道府県</div><div class="di-value">{{ guardian.prefecture ?? '-' }}</div></div>
            <div class="detail-item" style="grid-column:1/-1;"><div class="di-label">住所</div><div class="di-value">{{ guardian.address_line1 ?? '-' }}</div></div>
          </div>
        </div>
      </div>

      <div v-if="activeTab === 'students'" class="crm-card">
        <div class="form-section-title">担当生徒</div>
        <div v-if="!guardian.students?.length" class="empty-state" style="padding:1rem;">
          <div class="empty-desc">担当生徒がいません</div>
        </div>
        <table v-else class="crm-table">
          <thead><tr><th>生徒番号</th><th>氏名</th><th>コース</th><th>ステータス</th></tr></thead>
          <tbody>
            <tr v-for="s in guardian.students" :key="s.id" @click="$router.push(`/students/${s.id}`)">
              <td><span class="code-badge">{{ s.student_code }}</span></td>
              <td>{{ s.last_name }} {{ s.first_name }}</td>
              <td>{{ s.course }}</td>
              <td><CellRenderer type="status" :value="s.status" /></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="activeTab === 'consent'" class="crm-card">
        <div class="form-section-title">同意情報</div>
        <div class="detail-grid">
          <div class="detail-item"><div class="di-label">同意ステータス</div><div class="di-value"><CellRenderer type="status" :value="guardian.consent_status" /></div></div>
          <div class="detail-item"><div class="di-label">同意方法</div><div class="di-value">{{ guardian.consent_method ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">同意日</div><div class="di-value"><CellRenderer type="date" :value="guardian.consent_date" /></div></div>
        </div>
      </div>

      <div v-if="activeTab === 'audit'" class="crm-card">
        <div class="form-section-title">操作履歴</div>
        <div class="timeline">
          <div v-for="log in guardian.audit_logs" :key="log.id" class="timeline-item">
            <div class="timeline-time">{{ log.created_at?.slice(0, 16).replace('T', ' ') }} — {{ log.user_name }}</div>
            <div class="timeline-content">{{ log.action }}: {{ log.target_label }}</div>
          </div>
          <div v-if="!guardian.audit_logs?.length" class="empty-state" style="padding:1rem;">
            <div class="empty-desc">操作履歴がありません</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { guardiansApi } from '@/api/guardians'
import { useToastStore } from '@/stores/toast'
import CellRenderer from '@/components/common/CellRenderer.vue'

const route = useRoute()
const toast = useToastStore()
const guardian = ref<any>(null)
const loading = ref(true)
const activeTab = ref('basic')

const tabs = [
  { key: 'basic', label: '基本情報' },
  { key: 'students', label: '担当生徒' },
  { key: 'consent', label: '同意情報' },
  { key: 'audit', label: '操作履歴' },
]

async function load() {
  loading.value = true
  try {
    const res = await guardiansApi.get(Number(route.params.id))
    guardian.value = res.data.data
  } catch {
    toast.error('保護者情報の取得に失敗しました')
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>
