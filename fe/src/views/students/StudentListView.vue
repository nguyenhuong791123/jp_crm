<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">在籍生徒管理</h1>
      <RouterLink to="/students/new" class="btn btn-primary">新規生徒登録</RouterLink>
    </div>

    <div class="crm-card mb-3">
      <div class="row g-2">
        <div class="col-12 col-md-4">
          <input v-model="params.search" class="form-control" placeholder="生徒番号・氏名・フリガナで検索" @input="debouncedLoad" />
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.status" class="form-select" @change="load">
            <option value="">すべてのステータス</option>
            <option value="trial_applied">体験申込</option>
            <option value="trial_done">体験済</option>
            <option value="enrolled">入会</option>
            <option value="active">受講中</option>
            <option value="graduated">卒業</option>
            <option value="suspended">休会</option>
            <option value="withdrawn">退会</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.course" class="form-select" @change="load">
            <option value="">すべてのコース</option>
            <option value="英語塾 J PREP">英語塾 J PREP</option>
            <option value="J PREP Kids">J PREP Kids</option>
            <option value="J PREP A+">J PREP A+</option>
            <option value="Sunnyside International Kindergarten">Sunnyside Kindergarten</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.school_branch" class="form-select" @change="load">
            <option value="">すべての校舎</option>
            <option value="渋谷校">渋谷校</option>
            <option value="自由が丘校">自由が丘校</option>
            <option value="吉祥寺校">吉祥寺校</option>
            <option value="二子玉川校">二子玉川校</option>
            <option value="目黒校">目黒校</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <div class="form-check form-switch d-flex align-items-center h-100">
            <input v-model="params.suspended_only" class="form-check-input me-2" type="checkbox" id="suspendedOnly" @change="load" />
            <label class="form-check-label" for="suspendedOnly" style="font-size:12px;">休会中のみ</label>
          </div>
        </div>
      </div>
    </div>

    <DataTable
      :columns="columns"
      :rows="rows"
      :loading="loading"
      :meta="meta"
      :sort-by="params.sort_by"
      :sort-dir="params.sort_dir"
      :selectable="true"
      :bulk-actions="bulkActions"
      :row-actions="rowActions"
      row-key="id"
      @row-click="r => router.push(`/students/${(r as Record<string,unknown>).id}`)"
      @sort="onSort"
      @page-change="onPage"
      @row-action="onRowAction"
    >
      <template #cell-name="{ row }">
        {{ (row as Record<string,unknown>).last_name }} {{ (row as Record<string,unknown>).first_name }}
      </template>
      <template #cell-name_kana="{ row }">
        {{ (row as Record<string,unknown>).last_name_kana }} {{ (row as Record<string,unknown>).first_name_kana }}
      </template>
      <template #cell-status="{ value }">
        <StatusBadge :label="statusLabel(String(value))" :tone="statusTone(String(value))" />
      </template>
      <template #cell-course="{ value }">
        <span class="badge" style="background:rgba(18,60,126,0.1);color:var(--color-primary);font-size:11px;">{{ value }}</span>
      </template>
      <template #cell-instructor="{ row }">
        <div class="user-chip" v-if="(row as Record<string,unknown>).primary_instructor">
          <div class="avatar">{{ String(((row as Record<string,unknown>).primary_instructor as Record<string,unknown>)?.last_name_kanji ?? '').charAt(0) }}</div>
          <span>{{ ((row as Record<string,unknown>).primary_instructor as Record<string,unknown>)?.last_name_kanji }}</span>
        </div>
        <span v-else>-</span>
      </template>
    </DataTable>

    <ConfirmModal
      :show="confirmModal.show"
      :title="confirmModal.title"
      :message="confirmModal.message"
      :confirm-label="confirmModal.confirmLabel"
      :confirm-variant="confirmModal.variant"
      @confirm="confirmModal.onConfirm()"
      @cancel="confirmModal.show = false"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import DataTable from '@/components/common/DataTable.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import ConfirmModal from '@/components/common/ConfirmModal.vue'
import { studentsApi } from '@/api/students'
import { useToastStore } from '@/stores/toast'

const router = useRouter()
const toast = useToastStore()

const rows = ref<Record<string, unknown>[]>([])
const loading = ref(false)
const meta = ref<{ total: number; per_page: number; current_page: number; last_page: number } | undefined>()

const params = reactive({
  search: '', status: '', course: '', school_branch: '',
  suspended_only: false,
  sort_by: 'created_at', sort_dir: 'desc', page: 1, per_page: 20,
})

const columns = [
  { key: 'student_code', label: '生徒番号', type: 'code' },
  { key: 'name', label: '氏名', type: 'text' },
  { key: 'name_kana', label: 'フリガナ', type: 'text' },
  { key: 'course', label: 'コース', type: 'tag' },
  { key: 'school_branch', label: '校舎', type: 'text' },
  { key: 'instructor', label: '担当講師', type: 'user' },
  { key: 'enrollment_start_date', label: '入会日', type: 'date' },
  { key: 'status', label: 'ステータス', type: 'status' },
  { key: 'attendance_rate', label: '出席率', type: 'progress' },
  { key: 'last_lesson_date', label: '最終受講日', type: 'date' },
  { key: 'monthly_fee', label: '月謝', type: 'money' },
  { key: 'guardian_name', label: '保護者氏名', type: 'text' },
]

const bulkActions = [
  { key: 'export', label: 'CSV出力' },
  { key: 'status', label: '一括ステータス変更' },
]

const rowActions = [
  { key: 'detail', label: '詳細' },
  { key: 'edit', label: '編集' },
  { key: 'suspend', label: '休会申請' },
  { key: 'withdraw', label: '退会処理', variant: 'danger' },
]

const confirmModal = reactive({
  show: false, title: '', message: '', confirmLabel: '実行', variant: 'danger',
  onConfirm: () => {},
})

let debounceTimer: ReturnType<typeof setTimeout> | null = null
function debouncedLoad() {
  if (debounceTimer) clearTimeout(debounceTimer)
  debounceTimer = setTimeout(load, 300)
}

async function load() {
  loading.value = true
  try {
    const res = await studentsApi.list({
      search: params.search || undefined,
      status: params.status || undefined,
      course: params.course || undefined,
      school_branch: params.school_branch || undefined,
      suspended_only: params.suspended_only ? 'true' : undefined,
      sort_by: params.sort_by,
      sort_dir: params.sort_dir,
      page: params.page,
      per_page: params.per_page,
    })
    rows.value = res.data.data
    meta.value = res.data.meta
  } finally { loading.value = false }
}

function onSort(key: string, dir: string) { params.sort_by = key; params.sort_dir = dir; params.page = 1; load() }
function onPage(page: number) { params.page = page; load() }

function onRowAction(key: string, row: unknown) {
  const r = row as Record<string, unknown>
  if (key === 'detail') router.push(`/students/${r.id}`)
  else if (key === 'edit') router.push(`/students/${r.id}/edit`)
  else if (key === 'suspend') {
    confirmModal.title = '休会申請'
    confirmModal.message = `「${r.last_name} ${r.first_name}」を休会にしますか？`
    confirmModal.confirmLabel = '休会にする'
    confirmModal.variant = 'warning'
    confirmModal.show = true
    confirmModal.onConfirm = async () => {
      await studentsApi.changeStatus(Number(r.id), '休会申請を受け付ける', Number(r.state_version))
      toast.success('休会申請を受け付けました')
      confirmModal.show = false
      load()
    }
  } else if (key === 'withdraw') {
    confirmModal.title = '退会処理'
    confirmModal.message = `「${r.last_name} ${r.first_name}」を退会処理しますか？`
    confirmModal.confirmLabel = '退会処理'
    confirmModal.variant = 'danger'
    confirmModal.show = true
    confirmModal.onConfirm = async () => {
      await studentsApi.changeStatus(Number(r.id), '退会処理を行う', Number(r.state_version))
      toast.success('退会処理を完了しました')
      confirmModal.show = false
      load()
    }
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

onMounted(load)
</script>
