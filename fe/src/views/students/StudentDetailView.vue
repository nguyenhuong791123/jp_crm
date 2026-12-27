<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-3">
      <button class="btn btn-secondary btn-sm" @click="$router.push('/students')">← 一覧に戻る</button>
      <h1 class="page-title">生徒詳細</h1>
      <div class="ms-auto d-flex gap-2">
        <router-link :to="`/students/${student?.id}/edit`" class="btn btn-secondary btn-sm">編集</router-link>
      </div>
    </div>

    <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
    <div v-else-if="!student" class="empty-state"><div class="empty-title">生徒が見つかりません</div></div>
    <div v-else>
      <!-- サマリーカード -->
      <div class="summary-cards mb-4">
        <div class="summary-item">
          <div class="s-label">生徒番号</div>
          <div class="s-value" style="font-size:14px;"><span class="code-badge">{{ student.student_code }}</span></div>
        </div>
        <div class="summary-item">
          <div class="s-label">ステータス</div>
          <div class="s-value"><CellRenderer type="status" :value="student.status" /></div>
        </div>
        <div class="summary-item">
          <div class="s-label">出席率</div>
          <div class="s-value">{{ student.attendance_rate ?? '-' }}%</div>
        </div>
        <div class="summary-item">
          <div class="s-label">月謝</div>
          <div class="s-value" style="font-size:16px;">¥{{ Number(student.monthly_fee ?? 0).toLocaleString() }}</div>
        </div>
      </div>

      <!-- タブ -->
      <div class="crm-tabs">
        <button v-for="tab in tabs" :key="tab.key" :class="['tab-btn', { active: activeTab === tab.key }]" @click="activeTab = tab.key">{{ tab.label }}</button>
      </div>

      <!-- 基本情報タブ -->
      <div v-if="activeTab === 'basic'" class="crm-card mb-3">
        <div class="detail-section">
          <div class="form-section-title">基本情報</div>
          <div class="detail-grid">
            <div class="detail-item"><div class="di-label">氏名</div><div class="di-value">{{ student.last_name }} {{ student.first_name }}</div></div>
            <div class="detail-item"><div class="di-label">フリガナ</div><div class="di-value">{{ student.last_name_kana }} {{ student.first_name_kana }}</div></div>
            <div class="detail-item"><div class="di-label">生年月日</div><div class="di-value"><CellRenderer type="date" :value="student.date_of_birth" /></div></div>
            <div class="detail-item"><div class="di-label">性別</div><div class="di-value">{{ student.gender ?? '-' }}</div></div>
            <div class="detail-item"><div class="di-label">学年</div><div class="di-value">{{ student.school_grade }}</div></div>
            <div class="detail-item"><div class="di-label">コース</div><div class="di-value">{{ student.course }}</div></div>
            <div class="detail-item"><div class="di-label">担当校舎</div><div class="di-value">{{ student.school_branch }}</div></div>
            <div class="detail-item"><div class="di-label">入学日</div><div class="di-value"><CellRenderer type="date" :value="student.enrollment_start_date" /></div></div>
          </div>
        </div>
        <div class="detail-section">
          <div class="form-section-title">保護者情報</div>
          <div class="detail-grid">
            <div class="detail-item"><div class="di-label">保護者名</div><div class="di-value">{{ student.guardian_name }}</div></div>
            <div class="detail-item"><div class="di-label">続柄</div><div class="di-value">{{ student.guardian_relation ?? '-' }}</div></div>
            <div class="detail-item"><div class="di-label">電話番号</div><div class="di-value">{{ student.phone_primary }}</div></div>
            <div class="detail-item"><div class="di-label">メールアドレス</div><div class="di-value">{{ student.guardian_email }}</div></div>
          </div>
        </div>
      </div>

      <!-- 出欠タブ -->
      <div v-if="activeTab === 'attendance'" class="crm-card">
        <div class="form-section-title">出欠記録（直近）</div>
        <table class="crm-table">
          <thead><tr><th>日付</th><th>レッスン</th><th>状態</th></tr></thead>
          <tbody>
            <tr v-for="a in student.attendances?.slice(0, 20)" :key="a.id">
              <td><CellRenderer type="date" :value="a.lesson_date" /></td>
              <td>{{ a.lesson_name }}</td>
              <td><span :class="['status-badge', a.status === 'present' ? 'tone-primary' : 'tone-danger']">{{ a.status === 'present' ? '出席' : '欠席' }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- 成績タブ -->
      <div v-if="activeTab === 'scores'" class="crm-card">
        <div class="form-section-title">テスト成績</div>
        <table class="crm-table">
          <thead><tr><th>テスト名</th><th>日付</th><th>得点</th><th>偏差値</th></tr></thead>
          <tbody>
            <tr v-for="s in student.test_scores" :key="s.id">
              <td>{{ s.test_name }}</td>
              <td><CellRenderer type="date" :value="s.test_date" /></td>
              <td>{{ s.score }} / {{ s.max_score }}</td>
              <td>{{ s.deviation_score ?? '-' }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- 監査ログタブ -->
      <div v-if="activeTab === 'audit'" class="crm-card">
        <div class="form-section-title">操作履歴</div>
        <div class="timeline">
          <div v-for="log in student.audit_logs" :key="log.id" class="timeline-item">
            <div class="timeline-time">{{ log.created_at?.slice(0, 16).replace('T', ' ') }} — {{ log.user_name }}</div>
            <div class="timeline-content">{{ log.action }}: {{ log.target_label }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { studentsApi } from '@/api/students'
import { useToastStore } from '@/stores/toast'
import CellRenderer from '@/components/common/CellRenderer.vue'

const route = useRoute()
const toast = useToastStore()
const student = ref<any>(null)
const loading = ref(true)
const activeTab = ref('basic')

const tabs = [
  { key: 'basic', label: '基本情報' },
  { key: 'attendance', label: '出欠記録' },
  { key: 'scores', label: '成績' },
  { key: 'audit', label: '操作履歴' },
]

async function load() {
  loading.value = true
  try {
    const res = await studentsApi.get(Number(route.params.id))
    student.value = res.data.data
  } catch {
    toast.error('生徒情報の取得に失敗しました')
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>
