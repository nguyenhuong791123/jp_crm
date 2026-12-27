<template>
  <div>
    <!-- ページタイトル -->
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">スクール運営ダッシュボード</h1>
    </div>
    <p style="font-size:13px;color:var(--color-text-secondary);margin-bottom:1.5rem;">
      教室長・運営責任者が毎朝1画面で在籍状況・出席率・月謝収入・退会リスクを俯瞰し、当日の対応優先度を即座に判断するためのダッシュボードです。
    </p>

    <!-- 絞り込み＋クイック操作 -->
    <div class="d-flex flex-wrap gap-2 align-items-center mb-4">
      <select v-model="filter.period" class="form-select form-select-sm" style="width:auto;" @change="load">
        <option value="current_month">今月（{{ currentMonth }}）</option>
        <option value="last_month">先月</option>
        <option value="2_months_ago">2ヶ月前</option>
        <option value="first_half">2026年度上半期</option>
      </select>
      <select v-model="filter.branch" class="form-select form-select-sm" style="width:auto;" @change="load">
        <option value="all">全校舎</option>
        <option value="渋谷校">渋谷校</option>
        <option value="自由が丘校">自由が丘校</option>
        <option value="二子玉川校">二子玉川校</option>
        <option value="恵比寿校">恵比寿校</option>
      </select>
      <select v-model="filter.course" class="form-select form-select-sm" style="width:auto;" @change="load">
        <option value="all">全コース</option>
        <option value="英語塾 J PREP">英語塾 J PREP</option>
        <option value="J PREP Kids">J PREP Kids</option>
        <option value="J PREP A+">J PREP A+</option>
        <option value="Sunnyside International Kindergarten">Sunnyside Kindergarten</option>
      </select>
      <div class="ms-auto d-flex gap-2">
        <RouterLink to="/students/new" class="btn btn-sm btn-secondary">生徒を登録する</RouterLink>
        <RouterLink to="/students" class="btn btn-sm btn-primary">在籍生徒管理</RouterLink>
      </div>
    </div>

    <!-- ローディング -->
    <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>

    <template v-else-if="data">
      <!-- KPIカード -->
      <div class="row g-3 mb-4">
        <div v-for="kpi in data.kpis" :key="kpi.key" class="col-6 col-xl-2">
          <RouterLink :to="kpi.link" style="text-decoration:none;">
            <div class="kpi-card">
              <div class="kpi-label">{{ kpi.label }}</div>
              <div class="d-flex align-items-baseline">
                <span class="kpi-value" :style="{ color: toneColor(kpi.tone) }">{{ kpi.value }}</span>
                <span class="kpi-unit">{{ kpi.unit }}</span>
                <span class="kpi-trend" :style="{ color: toneColor(kpi.tone) }">{{ kpi.trend_label }}</span>
              </div>
              <div class="kpi-meta">目標: {{ kpi.target }}{{ kpi.unit }}</div>
              <div class="progress">
                <div class="progress-bar" :style="{ width: `${kpi.achievement}%`, background: toneColor(kpi.tone) }"></div>
              </div>
              <div class="kpi-meta">達成率 {{ kpi.achievement }}%</div>
            </div>
          </RouterLink>
        </div>
      </div>

      <!-- グラフ行1 -->
      <div class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
          <div class="crm-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div style="font-weight:700;font-size:14px;">在籍生徒数推移（過去12ヶ月）</div>
              <small style="color:var(--color-text-secondary);">↳ 月の点をクリックすると在籍生徒管理へ</small>
            </div>
            <LineChart v-if="data.charts.monthly_students.length" :chart-data="lineChartData" :options="lineOptions" style="height:200px;" />
          </div>
        </div>
        <div class="col-12 col-lg-4">
          <div class="crm-card">
            <div style="font-weight:700;font-size:14px;margin-bottom:1rem;">体験→入会ファネル</div>
            <div v-for="(step, i) in data.charts.funnel" :key="i" class="mb-2">
              <div class="d-flex justify-content-between" style="font-size:12px;">
                <span>{{ step.step }}</span><span style="font-weight:700;">{{ step.count }}名</span>
              </div>
              <div class="progress" style="height:8px;">
                <div class="progress-bar" :style="{ width: funnelPct(i, data.charts.funnel) + '%', background: 'var(--color-primary)' }"></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- グラフ行2 -->
      <div class="row g-3 mb-4">
        <div class="col-12 col-lg-4">
          <div class="crm-card">
            <div style="font-weight:700;font-size:14px;margin-bottom:1rem;">コース別 在籍構成</div>
            <DoughnutChart v-if="donutData.labels.length" :chart-data="donutData" :options="donutOptions" style="height:200px;" />
          </div>
        </div>
        <div class="col-12 col-lg-4">
          <div class="crm-card">
            <div style="font-weight:700;font-size:14px;margin-bottom:1rem;">曜日×時限 教室稼働</div>
            <div class="heatmap-grid">
              <div class="heatmap-header">
                <div></div>
                <div v-for="slot in heatmapSlots" :key="slot" class="heatmap-slot">{{ slot }}</div>
              </div>
              <div v-for="day in heatmapDays" :key="day" class="heatmap-row">
                <div class="heatmap-day">{{ day }}</div>
                <div
                  v-for="slot in heatmapSlots"
                  :key="slot"
                  class="heatmap-cell"
                  :style="{ background: heatmapColor(heatmapRate(day, slot, data.charts.heatmap)) }"
                  :title="`${day}${slot} ${heatmapRate(day, slot, data.charts.heatmap)}%`"
                ></div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-12 col-lg-4">
          <div class="crm-card">
            <div style="font-weight:700;font-size:14px;margin-bottom:1rem;">出席率 vs 成績</div>
            <div style="height:200px;overflow:auto;">
              <div v-for="s in data.charts.scatter" :key="s.student_id" class="d-flex align-items-center gap-2 mb-1" style="font-size:11px;">
                <span :style="{ color: s.risk ? 'var(--color-danger)' : 'var(--color-text-secondary)' }">●</span>
                <span style="flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ s.name }}</span>
                <span>出{{ s.attendance }}%</span>
                <span>{{ s.avg_score }}点</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- グラフ行3: 入会・退会推移 -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="crm-card">
            <div style="font-weight:700;font-size:14px;margin-bottom:1rem;">入会・退会推移</div>
            <BarChart v-if="barData.labels.length" :chart-data="barData" :options="barOptions" style="height:200px;" />
          </div>
        </div>
      </div>

      <!-- インサイト＋アラート＋タスク -->
      <div class="row g-3 mb-4">
        <div class="col-12 col-lg-6">
          <div class="crm-card">
            <div style="font-weight:700;font-size:14px;margin-bottom:1rem;">インサイト</div>
            <div v-for="(ins, i) in data.insights" :key="i" :class="['insight-card', `tone-${ins.tone}`]">
              <div style="font-weight:600;font-size:13px;margin-bottom:0.25rem;">{{ ins.title }}</div>
              <div style="font-size:12px;color:var(--color-text-secondary);">{{ ins.action }}</div>
            </div>
          </div>
          <div class="crm-card mt-3">
            <div style="font-weight:700;font-size:14px;margin-bottom:1rem;">アラート</div>
            <RouterLink
              v-for="(alert, i) in data.alerts"
              :key="i"
              :to="alert.link"
              class="alert-item"
              style="text-decoration:none;"
            >
              <span :style="{ color: alert.tone === 'danger' ? 'var(--color-danger)' : 'var(--color-warning)', fontSize: '16px' }">⚠</span>
              <span style="font-size:13px;color:var(--color-text-primary);">{{ alert.message }}</span>
            </RouterLink>
          </div>
        </div>
        <div class="col-12 col-lg-6">
          <div class="crm-card">
            <div style="font-weight:700;font-size:14px;margin-bottom:1rem;">タスク</div>
            <div v-for="(task, i) in data.tasks" :key="i" class="d-flex align-items-center gap-2 mb-2 p-2" style="border:1px solid var(--color-border);border-radius:var(--radius-control);">
              <input type="checkbox" :disabled="true" />
              <div style="flex:1;">
                <div style="font-size:13px;">{{ task.title }}</div>
                <div style="font-size:11px;color:var(--color-text-secondary);">期限: {{ task.due }}</div>
              </div>
              <StatusBadge :label="taskLabel(task.status)" :tone="task.tone" />
            </div>
          </div>
        </div>
      </div>

      <!-- 最近の操作 -->
      <div class="crm-card">
        <div style="font-weight:700;font-size:14px;margin-bottom:1rem;">最近の操作</div>
        <div v-if="data.activities.length === 0" class="empty-state">
          <div class="empty-icon">📝</div>
          <div class="empty-title">操作履歴がありません</div>
        </div>
        <div v-for="(act, i) in data.activities" :key="i" class="d-flex align-items-center gap-2 mb-2">
          <div class="user-chip">
            <div class="avatar">{{ (act.user ?? 'S').charAt(0) }}</div>
          </div>
          <div style="flex:1;font-size:13px;">
            <span style="font-weight:600;">{{ act.user }}</span>
            <span style="color:var(--color-text-secondary);"> ― {{ act.content }}</span>
          </div>
          <span style="font-size:11px;color:var(--color-text-secondary);">{{ act.time }}</span>
          <StatusBadge label="完了" tone="success" />
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { Line as LineChart, Doughnut as DoughnutChart, Bar as BarChart } from 'vue-chartjs'
import {
  Chart as ChartJS,
  CategoryScale, LinearScale, PointElement, LineElement,
  ArcElement, BarElement, Title, Tooltip, Legend, Filler
} from 'chart.js'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { dashboardApi } from '@/api/dashboard'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, ArcElement, BarElement, Title, Tooltip, Legend, Filler)

interface KPI {
  key: string; label: string; value: number; unit: string
  trend: number; trend_label: string; tone: string
  target: number; achievement: number; link: string
}

interface DashboardData {
  kpis: KPI[]
  charts: {
    monthly_students: { month: string; count: number; target: number }[]
    course_distribution: { course: string; count: number }[]
    enroll_withdraw: { month: string; enrolled: number; withdrawn: number }[]
    funnel: { step: string; count: number }[]
    heatmap: { day: string; slot: string; rate: number }[]
    scatter: { student_id: number; name: string; attendance: number; avg_score: number; risk: boolean }[]
  }
  insights: { tone: string; title: string; action: string }[]
  alerts: { tone: string; message: string; link: string }[]
  tasks: { title: string; due: string; status: string; tone: string }[]
  activities: { time: string; user: string; content: string; status: string }[]
}

const loading = ref(false)
const data = ref<DashboardData | null>(null)

const filter = reactive({ period: 'current_month', branch: 'all', course: 'all' })

const now = new Date()
const currentMonth = `${now.getFullYear()}年${now.getMonth() + 1}月`

async function load() {
  loading.value = true
  try {
    const res = await dashboardApi.get(filter)
    data.value = res.data.data
  } finally {
    loading.value = false
  }
}

onMounted(load)

function toneColor(tone: string): string {
  const map: Record<string, string> = {
    success: 'var(--color-success)',
    danger: 'var(--color-danger)',
    warning: 'var(--color-warning)',
    primary: 'var(--color-primary)',
    neutral: 'var(--color-text-secondary)',
  }
  return map[tone] ?? 'var(--color-text-primary)'
}

function taskLabel(status: string): string {
  return { pending: '未着手', in_progress: '対応中', not_started: '未開始', done: '完了' }[status] ?? status
}

function funnelPct(i: number, funnel: { count: number }[]): number {
  if (!funnel.length || funnel[0].count === 0) return 0
  return Math.round(funnel[i].count / funnel[0].count * 100)
}

// チャートデータ
const lineChartData = computed(() => {
  const ms = data.value?.charts.monthly_students ?? []
  return {
    labels: ms.map(m => m.month),
    datasets: [
      { label: '在籍数', data: ms.map(m => m.count), borderColor: '#123C7E', backgroundColor: 'rgba(18,60,126,0.1)', fill: true, tension: 0.3 },
      { label: '目標', data: ms.map(m => m.target), borderColor: '#B45309', borderDash: [4, 4], pointRadius: 0 },
    ],
  }
})

const lineOptions = {
  responsive: true, maintainAspectRatio: false,
  plugins: { legend: { display: true, position: 'top' as const } },
  scales: { y: { beginAtZero: false } },
}

const donutData = computed(() => {
  const cd = data.value?.charts.course_distribution ?? []
  return {
    labels: cd.map(c => c.course),
    datasets: [{ data: cd.map(c => c.count), backgroundColor: ['#123C7E', '#007AFF', '#67ABC4', '#15803D'] }],
  }
})

const donutOptions = {
  responsive: true, maintainAspectRatio: false,
  plugins: { legend: { position: 'bottom' as const, labels: { font: { size: 11 } } } },
}

const barData = computed(() => {
  const ew = data.value?.charts.enroll_withdraw ?? []
  return {
    labels: ew.map(m => m.month),
    datasets: [
      { label: '入会', data: ew.map(m => m.enrolled), backgroundColor: '#123C7E' },
      { label: '退会', data: ew.map(m => m.withdrawn), backgroundColor: '#B91C1C' },
    ],
  }
})

const barOptions = {
  responsive: true, maintainAspectRatio: false,
  plugins: { legend: { position: 'top' as const } },
  scales: { x: { stacked: false }, y: { beginAtZero: true } },
}

const heatmapDays = ['月', '火', '水', '木', '金', '土']
const heatmapSlots = ['16:00', '17:30', '19:00', '20:30']

function heatmapRate(day: string, slot: string, heatmap: { day: string; slot: string; rate: number }[]): number {
  return heatmap.find(h => h.day === day && h.slot === slot)?.rate ?? 0
}

function heatmapColor(rate: number): string {
  if (rate >= 90) return 'rgba(18,60,126,0.8)'
  if (rate >= 75) return 'rgba(18,60,126,0.5)'
  if (rate >= 60) return 'rgba(180,83,9,0.4)'
  return 'rgba(185,28,28,0.3)'
}
</script>

<style scoped>
.heatmap-grid { font-size: 11px; }
.heatmap-header { display: grid; grid-template-columns: 30px repeat(4, 1fr); gap: 2px; margin-bottom: 2px; }
.heatmap-slot { text-align: center; color: var(--color-text-secondary); padding: 2px; }
.heatmap-row { display: grid; grid-template-columns: 30px repeat(4, 1fr); gap: 2px; margin-bottom: 2px; }
.heatmap-day { display: flex; align-items: center; color: var(--color-text-secondary); }
.heatmap-cell { height: 28px; border-radius: 4px; cursor: pointer; transition: opacity 0.15s; }
.heatmap-cell:hover { opacity: 0.8; }
</style>
