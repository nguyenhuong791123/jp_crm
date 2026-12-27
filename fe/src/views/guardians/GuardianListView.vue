<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">保護者管理</h1>
      <RouterLink to="/guardians/new" class="btn btn-primary">保護者を新規登録</RouterLink>
    </div>

    <div class="crm-card mb-3">
      <div class="row g-2">
        <div class="col-12 col-md-4">
          <input v-model="params.search" class="form-control" placeholder="保護者氏名・電話番号・メールアドレスで検索" @input="debouncedLoad" />
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.consent_status" class="form-select" @change="load">
            <option value="">すべての同意状態</option>
            <option value="registered">登録済（同意未取得）</option>
            <option value="consented">同意済</option>
            <option value="consent_revoked">同意撤回</option>
            <option value="deletion_requested">削除依頼中</option>
            <option value="deleted">削除完了</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.school" class="form-select" @change="load">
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
            <input v-model="params.deletion_only" class="form-check-input me-2" type="checkbox" id="deletionOnly" @change="load" />
            <label class="form-check-label" for="deletionOnly" style="font-size:12px;">削除依頼中のみ</label>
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
      @row-click="r => router.push(`/guardians/${(r as Record<string,unknown>).id}`)"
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
      <template #cell-consent_status="{ value }">
        <StatusBadge :label="consentLabel(String(value))" :tone="consentTone(String(value))" />
      </template>
    </DataTable>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import DataTable from '@/components/common/DataTable.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { guardiansApi } from '@/api/guardians'
import { useToastStore } from '@/stores/toast'

const router = useRouter()
const toast = useToastStore()

const rows = ref<Record<string, unknown>[]>([])
const loading = ref(false)
const meta = ref<{ total: number; per_page: number; current_page: number; last_page: number } | undefined>()

const params = reactive({
  search: '', consent_status: '', school: '', deletion_only: false,
  sort_by: 'created_at', sort_dir: 'desc', page: 1, per_page: 20,
})

const columns = [
  { key: 'guardian_code', label: '保護者コード', type: 'code' },
  { key: 'name', label: '保護者氏名', type: 'text' },
  { key: 'name_kana', label: 'フリガナ', type: 'text' },
  { key: 'phone_primary', label: '電話番号（主）', type: 'text' },
  { key: 'email_primary', label: 'メールアドレス', type: 'text' },
  { key: 'school', label: '担当校舎', type: 'text' },
  { key: 'students_count', label: '担当生徒数', type: 'number' },
  { key: 'consent_status', label: '同意ステータス', type: 'status' },
  { key: 'consent_date', label: '同意取得日', type: 'date' },
  { key: 'deletion_requested_at', label: '削除依頼日', type: 'date' },
  { key: 'created_at', label: '登録日', type: 'date' },
  { key: 'updated_at', label: '最終更新日時', type: 'date' },
]

const bulkActions = [
  { key: 'mail', label: '同意未取得者へ一斉メール送信' },
  { key: 'export', label: 'CSVエクスポート' },
]

const rowActions = [
  { key: 'detail', label: '詳細' },
  { key: 'edit', label: '編集' },
  { key: 'consent', label: '同意を記録する' },
  { key: 'deletion', label: '削除依頼', variant: 'danger' },
]

let debounceTimer: ReturnType<typeof setTimeout> | null = null
function debouncedLoad() {
  if (debounceTimer) clearTimeout(debounceTimer)
  debounceTimer = setTimeout(load, 300)
}

async function load() {
  loading.value = true
  try {
    const res = await guardiansApi.list({
      search: params.search || undefined,
      consent_status: params.consent_status || undefined,
      school: params.school || undefined,
      deletion_only: params.deletion_only ? 'true' : undefined,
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
  if (key === 'detail') router.push(`/guardians/${r.id}`)
  else if (key === 'edit') router.push(`/guardians/${r.id}/edit`)
  else if (key === 'consent') {
    guardiansApi.changeStatus(Number(r.id), '個人情報取扱同意を記録する', Number(r.state_version))
      .then(() => { toast.success('同意を記録しました'); load() })
  } else if (key === 'deletion') {
    guardiansApi.changeStatus(Number(r.id), '個人情報削除依頼を受け付ける', Number(r.state_version))
      .then(() => { toast.success('削除依頼を受け付けました'); load() })
  }
}

function consentLabel(s: string): string {
  const m: Record<string, string> = { registered: '登録済（同意未取得）', consented: '同意済', consent_revoked: '同意撤回', deletion_requested: '削除依頼中', deleted: '削除完了' }
  return m[s] ?? s
}
function consentTone(s: string): string {
  const m: Record<string, string> = { registered: 'warning', consented: 'primary', consent_revoked: 'danger', deletion_requested: 'danger', deleted: 'neutral' }
  return m[s] ?? 'neutral'
}

onMounted(load)
</script>
