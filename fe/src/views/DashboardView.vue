<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">スクール運営ダッシュボード</h1>
      <div class="d-flex gap-2">
        <select v-model="period" class="form-select form-select-sm" style="width:auto;" @change="load">
          <option value="current_month">今月</option>
          <option value="last_month">先月</option>
          <option value="2_months_ago">2ヶ月前</option>
          <option value="first_half">上半期</option>
        </select>
        <select v-model="branch" class="form-select form-select-sm" style="width:auto;" @change="load">
          <option value="all">全校舎</option>
          <option value="渋谷校">渋谷校</option>
          <option value="自由が丘校">自由が丘校</option>
          <option value="吉祥寺校">吉祥寺校</option>
          <option value="二子玉川校">二子玉川校</option>
          <option value="目黒校">目黒校</option>
        </select>
      </div>
    </div>

    <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>

    <template v-else>
      <!-- KPI カード -->
      <div class="row g-3 mb-4">
        <div v-for="kpi in data?.kpis" :key="kpi.key" class="col-6 col-lg-4 col-xl-2">
          <div class="kpi-card" @click="$router.push(kpi.link)">
            <div class="kpi-label">{{ kpi.label }}</div>
            <div class="d-flex align-items-baseline gap-1">
              <span class="kpi-value">{{ kpi.value }}</span>
              <span class="kpi-unit">{{ kpi.unit }}</span>
              <span :class="['kpi-trend', kpiTrendClass(kpi)]" style="font-size:11px;">{{ kpi.trend_label }}</span>
            </div>
            <div class="progress mt-2">
              <div class="progress-bar" :style="{ width: `${kpi.achievement}%`, background: `var(--color-${kpi.tone})` }"></div>
            </div>
            <div class="kpi-meta">目標: {{ kpi.target }}{{ kpi.unit }} 達成率: {{ kpi.achievement }}%</div>
          </div>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <!-- インサイト -->
        <div class="col-lg-6">
          <div class="crm-card h-100">
            <div class="form-section-title">AI インサイト</div>
            <div v-for="insight in data?.insights" :key="insight.title" :class="['insight-card', `tone-${insight.tone}`]">
              <div style="font-size:13px;font-weight:600;margin-bottom:4px;">{{ insight.title }}</div>
              <div style="font-size:12px;color:var(--color-text-secondary);">{{ insight.action }}</div>
            </div>
          </div>
        </div>

        <!-- アラート -->
        <div class="col-lg-6">
          <div class="crm-card h-100">
            <div class="form-section-title">アクションが必要な事項</div>
            <div v-for="alert in data?.alerts" :key="alert.message" class="alert-item" @click="$router.push(alert.link)">
              <span>{{ alert.tone === 'danger' ? '🔴' : '🟡' }}</span>
              <span style="font-size:13px;">{{ alert.message }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <!-- タスク -->
        <div class="col-lg-6">
          <div class="crm-card">
            <div class="form-section-title">今日のタスク</div>
            <table class="crm-table">
              <thead>
                <tr>
                  <th>タスク</th>
                  <th>期日</th>
                  <th>状態</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="task in data?.tasks" :key="task.title">
                  <td>{{ task.title }}</td>
                  <td style="font-size:12px;">{{ task.due }}</td>
                  <td><span :class="['status-badge', `tone-${task.tone}`]">{{ taskStatusLabel(task.status) }}</span></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- 最近の活動 -->
        <div class="col-lg-6">
          <div class="crm-card">
            <div class="form-section-title">最近の活動</div>
            <div class="timeline">
              <div v-for="activity in data?.activities" :key="activity.time + activity.content" class="timeline-item">
                <div class="timeline-time">{{ activity.time }} — {{ activity.user }}</div>
                <div class="timeline-content">{{ activity.content }}</div>
              </div>
              <div v-if="!data?.activities?.length" class="empty-state" style="padding:1rem;">
                <div class="empty-desc">活動履歴がありません</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 在籍推移グラフ（簡易表示） -->
      <div class="crm-card mb-4">
        <div class="form-section-title">在籍生徒数推移（過去12ヶ月）</div>
        <div style="overflow-x:auto;">
          <div style="display:flex;align-items:flex-end;gap:8px;min-width:600px;height:120px;padding:0 1rem;">
            <div
              v-for="item in data?.charts?.monthly_students"
              :key="item.month"
              style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;"
            >
              <div style="font-size:11px;font-weight:600;color:var(--color-text-primary);">{{ item.count }}</div>
              <div
                :style="{
                  width: '100%',
                  height: `${Math.max(8, (item.count / 200) * 80)}px`,
                  background: 'var(--color-primary)',
                  borderRadius: '4px 4px 0 0',
                  opacity: 0.8,
                }"
              ></div>
              <div style="font-size:9px;color:var(--color-text-secondary);text-align:center;white-space:nowrap;">{{ item.month.slice(-3) }}</div>
            </div>
          </div>
        </div>
      </div>

      <!-- コース別構成 -->
      <div class="crm-card">
        <div class="form-section-title">コース別在籍構成</div>
        <div class="d-flex flex-wrap gap-3">
          <div
            v-for="item in data?.charts?.course_distribution"
            :key="item.course"
            style="display:flex;align-items:center;gap:0.5rem;"
          >
            <div style="width:12px;height:12px;border-radius:3px;background:var(--color-primary);opacity:0.7;"></div>
            <span style="font-size:13px;">{{ item.course }}</span>
            <span style="font-size:13px;font-weight:700;">{{ item.count }}名</span>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { dashboardApi } from '@/api/dashboard'
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()
const loading = ref(true)
const data = ref<any>(null)
const period = ref('current_month')
const branch = ref('all')

async function load() {
  loading.value = true
  try {
    const res = await dashboardApi.get({ period: period.value, branch: branch.value })
    data.value = res.data.data
  } catch {
    toast.error('ダッシュボードデータの取得に失敗しました')
  } finally {
    loading.value = false
  }
}

function kpiTrendClass(kpi: any) {
  if (kpi.key === 'churn') {
    return kpi.trend <= 0 ? 'text-success' : 'text-danger'
  }
  return kpi.trend >= 0 ? 'text-success' : 'text-danger'
}

function taskStatusLabel(status: string) {
  const labels: Record<string, string> = {
    pending: '未着手',
    in_progress: '対応中',
    not_started: '未開始',
    done: '完了',
  }
  return labels[status] ?? status
}

onMounted(load)
</script>
