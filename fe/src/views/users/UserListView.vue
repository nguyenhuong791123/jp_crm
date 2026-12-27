<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">ユーザー・ロール管理</h1>
      <RouterLink to="/users/invite" class="btn btn-primary">ユーザーを招待する</RouterLink>
    </div>

    <!-- 検索・絞り込み -->
    <div class="crm-card mb-3">
      <div class="row g-2">
        <div class="col-12 col-md-4">
          <input v-model="params.search" class="form-control" placeholder="氏名・メールアドレス・ユーザーIDで検索" @input="debouncedLoad" />
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.status" class="form-select" @change="load">
            <option value="">すべてのステータス</option>
            <option value="invited">招待済</option>
            <option value="active">有効</option>
            <option value="suspended">停止中</option>
            <option value="invitation_expired">招待期限切れ</option>
            <option value="deleted">削除済</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.role" class="form-select" @change="load">
            <option value="">すべてのロール</option>
            <option value="system_admin">システム管理者</option>
            <option value="head_admin">本部管理者</option>
            <option value="branch_admin">校舎管理者</option>
            <option value="staff">教室スタッフ</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.branch_id" class="form-select" @change="load">
            <option value="">すべての校舎</option>
            <option value="本部">本部</option>
            <option value="渋谷校">渋谷校</option>
            <option value="自由が丘校">自由が丘校</option>
            <option value="たまプラーザ校">たまプラーザ校</option>
            <option value="中野校">中野校</option>
            <option value="横浜校">横浜校</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.mfa_enabled" class="form-select" @change="load">
            <option value="">MFA: すべて</option>
            <option value="true">設定済</option>
            <option value="false">未設定</option>
          </select>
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
      @row-click="r => router.push(`/users/${(r as Record<string,unknown>).id}`)"
      @sort="onSort"
      @page-change="onPage"
      @row-action="onRowAction"
      @bulk-action="onBulkAction"
    >
      <template #cell-full_name="{ row }">
        <div class="user-chip">
          <div class="avatar">{{ String((row as Record<string,unknown>).full_name ?? '').charAt(0) }}</div>
          <span>{{ (row as Record<string,unknown>).full_name }}</span>
        </div>
      </template>
      <template #cell-status="{ value }">
        <StatusBadge :label="statusLabel(String(value))" :tone="statusTone(String(value))" />
      </template>
      <template #cell-role="{ value }">
        <span class="badge" style="background:rgba(18,60,126,0.1);color:var(--color-primary);font-size:11px;">{{ roleLabel(String(value)) }}</span>
      </template>
      <template #cell-mfa_enabled="{ value }">
        <span class="badge" :style="{ background: value ? 'rgba(21,128,61,0.1)' : 'rgba(100,116,139,0.1)', color: value ? '#15803D' : '#64748B', fontSize: '11px' }">
          {{ value ? '設定済' : '未設定' }}
        </span>
      </template>
    </DataTable>

    <ConfirmModal
      :show="confirmModal.show"
      :title="confirmModal.title"
      :message="confirmModal.message"
      :confirm-label="confirmModal.confirmLabel"
      :confirm-variant="confirmModal.variant"
      @confirm="confirmModal.onConfirm"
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
import { usersApi } from '@/api/users'
import { useToastStore } from '@/stores/toast'

const router = useRouter()
const toast = useToastStore()

const rows = ref<Record<string, unknown>[]>([])
const loading = ref(false)
const meta = ref<{ total: number; per_page: number; current_page: number; last_page: number } | undefined>()

const params = reactive({
  search: '', status: '', role: '', branch_id: '', mfa_enabled: '',
  sort_by: 'created_at', sort_dir: 'desc', page: 1, per_page: 20,
})

const columns = [
  { key: 'user_code', label: 'ユーザーID', type: 'code' },
  { key: 'full_name', label: '氏名', type: 'text' },
  { key: 'email', label: 'メールアドレス', type: 'text' },
  { key: 'role', label: 'ロール', type: 'tag' },
  { key: FILE: fe/src/views/users/UserListView.vue
```vue
<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">ユーザー・ロール管理</h1>
      <RouterLink to="/users/invite" class="btn btn-primary">ユーザーを招待する</RouterLink>
    </div>

    <div class="crm-card mb-3">
      <div class="row g-2">
        <div class="col-12 col-md-4">
          <input v-model="params.search" class="form-control" placeholder="氏名・メールアドレス・ユーザーIDで検索" @input="debouncedLoad" />
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.status" class="form-select" @change="load">
            <option value="">すべてのステータス</option>
            <option value="invited">招待済</option>
            <option value="active">有効</option>
            <option value="suspended">停止中</option>
            <option value="invitation_expired">招待期限切れ</option>
            <option value="deleted">削除済</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.role" class="form-select" @change="load">
            <option value="">すべてのロール</option>
            <option value="system_admin">システム管理者</option>
            <option value="head_admin">本部管理者</option>
            <option value="branch_admin">校舎管理者</option>
            <option value="staff">教室スタッフ</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.branch_id" class="form-select" @change="load">
            <option value="">すべての校舎</option>
            <option value="本部">本部</option>
            <option value="渋谷校">渋谷校</option>
            <option value="自由が丘校">自由が丘校</option>
            <option value="たまプラーザ校">たまプラーザ校</option>
            <option value="中野校">中野校</option>
            <option value="横浜校">横浜校</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <select v-model="params.mfa_enabled" class="form-select" @change="load">
            <option value="">MFA: すべて</option>
            <option value="true">設定済</option>
            <option value="false">未設定</option>
          </select>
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
      @row-click="r => router.push(`/users/${(r as Record<string,unknown>).id}`)"
      @sort="onSort"
      @page-change="onPage"
      @row-action="onRowAction"
      @bulk-action="onBulkAction"
    >
      <template #cell-full_name="{ row }">
        <div class="user-chip">
          <div class="avatar">{{ String((row as Record<string,unknown>).full_name ?? '').charAt(0) }}</div>
          <span>{{ (row as Record<string,unknown>).full_name }}</span>
        </div>
      </template>
      <template #cell-status="{ value }">
        <StatusBadge :label="statusLabel(String(value))" :tone="statusTone(String(value))" />
      </template>
      <template #cell-role="{ value }">
        <span class="badge" style="background:rgba(18,60,126,0.1);color:var(--color-primary);font-size:11px;">{{ roleLabel(String(value)) }}</span>
      </template>
      <template #cell-mfa_enabled="{ value }">
        <span class="badge" :style="{ background: value ? 'rgba(21,128,61,0.1)' : 'rgba(100,116,139,0.1)', color: value ? '#15803D' : '#64748B', fontSize: '11px' }">
          {{ value ? '設定済' : '未設定' }}
        </span>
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
import { usersApi } from '@/api/users'
import { useToastStore } from '@/stores/toast'

const router = useRouter()
const toast = useToastStore()

const rows = ref<Record<string, unknown>[]>([])
const loading = ref(false)
const meta = ref<{ total: number; per_page: number; current_page: number; last_page: number } | undefined>()

const params = reactive({
  search: '', status: '', role: '', branch_id: '', mfa_enabled: '',
  sort_by: 'created_at', sort_dir: 'desc', page: 1, per_page: 20,
})

const columns = [
  { key: 'user_code', label: 'ユーザーID', type: 'code' },
  { key: 'full_name', label: '氏名', type: 'text' },
  { key: 'email', label: 'メールアドレス', type: 'text' },
  { key: 'role', label: 'ロール', type: 'tag' },
  { key: 'branch_id', label: '所属校舎', type: 'text' },
  { key: 'status', label: 'ステータス', type: 'status' },
  { key: 'mfa_enabled', label: 'MFA', type: 'tag' },
  { key: 'last_login_at', label: '最終ログイン', type: 'date' },
  { key: 'invited_at', label: '招待日', type: 'date' },
  { key: 'created_at', label: '登録日時', type: 'date' },
]

const bulkActions = [
  { key: 'resend', label: '招待メールを再送する' },
  { key: 'suspend', label: 'アカウントを停止する' },
  { key: 'export', label: 'CSVエクスポート' },
]

const rowActions = [
  { key: 'detail', label: '詳細' },
  { key: 'edit', label: '編集' },
  { key: 'resend', label: '再送' },
  { key: 'suspend', label: '停止', variant: 'danger' },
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
    const res = await usersApi.list({
      search: params.search || undefined,
      status: params.status || undefined,
      role: params.role || undefined,
      branch_id: params.branch_id || undefined,
      mfa_enabled: params.mfa_enabled || undefined,
      sort_by: params.sort_by,
      sort_dir: params.sort_dir,
      page: params.page,
      per_page: params.per_page,
    })
    rows.value = res.data.data.map((u: Record<string, unknown>) => ({
      ...u,
      full_name: `${u.last_name_kanji ?? ''} ${u.first_name_kanji ?? ''}`.trim(),
    }))
    meta.value = res.data.meta
  } finally {
    loading.value = false
  }
}

function onSort(key: string, dir: string) {
  params.sort_by = key; params.sort_dir = dir; params.page = 1; load()
}
function onPage(page: number) { params.page = page; load() }

function onRowAction(key: string, row: unknown) {
  const r = row as Record<string, unknown>
  if (key === 'detail') router.push(`/users/${r.id}`)
  else if (key === 'edit') router.push(`/users/${r.id}/edit`)
  else if (key === 'resend') {
    usersApi.resendInvite(Number(r.id)).then(() => { toast.success('招待メールを再送しました'); load() })
  } else if (key === 'suspend') {
    confirmModal.title = 'アカウント停止'
    confirmModal.message = `「${r.full_name}」のアカウントを停止しますか？`
    confirmModal.confirmLabel = '停止する'
    confirmModal.variant = 'danger'
    confirmModal.show = true
    confirmModal.onConfirm = async () => {
      await usersApi.suspend(Number(r.id), Number(r.state_version))
      toast.success('アカウントを停止しました')
      confirmModal.show = false
      load()
    }
  }
}

function onBulkAction(key: string, selected: unknown[]) {
  if (key === 'resend') {
    Promise.all(selected.map(id => usersApi.resendInvite(Number(id))))
      .then(() => { toast.success(`${selected.length}件に招待メールを再送しました`); load() })
  }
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

onMounted(load)
</script>
```
