<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">ユーザー・ロール管理</h1>
      <router-link to="/users/invite" class="btn btn-primary">＋ ユーザーを招待する</router-link>
    </div>

    <div class="crm-card mb-3">
      <div class="row g-2">
        <div class="col-md-3">
          <input v-model="filters.search" class="form-control" placeholder="氏名・メール・IDで検索" @input="debouncedLoad" />
        </div>
        <div class="col-md-2">
          <select v-model="filters.status" class="form-select" @change="load">
            <option value="">すべてのステータス</option>
            <option value="invited">招待済</option>
            <option value="active">有効</option>
            <option value="suspended">停止中</option>
          </select>
        </div>
        <div class="col-md-2">
          <select v-model="filters.role" class="form-select" @change="load">
            <option value="">すべてのロール</option>
            <option value="system_admin">システム管理者</option>
            <option value="head_admin">本部管理者</option>
            <option value="branch_admin">校舎管理者</option>
            <option value="staff">教室スタッフ</option>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button class="btn btn-secondary" @click="resetFilters">リセット</button>
        </div>
      </div>
    </div>

    <div class="crm-card">
      <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
      <div v-else-if="users.length === 0" class="empty-state">
        <div class="empty-icon">👥</div>
        <div class="empty-title">ユーザーが見つかりません</div>
      </div>
      <table v-else class="crm-table">
        <thead>
          <tr>
            <th>ユーザーID</th>
            <th>氏名</th>
            <th>メールアドレス</th>
            <th>ロール</th>
            <th>所属校舎</th>
            <th>ステータス</th>
            <th>最終ログイン</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="u in users" :key="u.id" @click="$router.push(`/users/${u.id}`)">
            <td><span class="code-badge">{{ u.user_code }}</span></td>
            <td>
              <div class="user-chip">
                <div class="avatar">{{ u.last_name_kanji?.charAt(0) }}</div>
                <div>
                  <div>{{ u.last_name_kanji }} {{ u.first_name_kanji }}</div>
                  <div style="font-size:11px;color:var(--color-text-secondary);">{{ u.last_name_kana }} {{ u.first_name_kana }}</div>
                </div>
              </div>
            </td>
            <td style="font-size:12px;">{{ u.email }}</td>
            <td><span :class="['status-badge', roleColor(u.role)]">{{ roleLabel(u.role) }}</span></td>
            <td>{{ u.branch_id ?? '-' }}</td>
            <td><CellRenderer type="status" :value="u.status" /></td>
            <td><CellRenderer type="date" :value="u.last_login_at" /></td>
            <td @click.stop>
              <router-link :to="`/users/${u.id}`" class="btn btn-secondary btn-sm">詳細</router-link>
            </td>
          </tr>
        </tbody>
      </table>

      <div v-if="meta.last_page > 1" class="crm-pagination">
        <span>{{ meta.total }}件中 {{ (meta.current_page - 1) * meta.per_page + 1 }}〜{{ Math.min(meta.current_page * meta.per_page, meta.total) }}件</span>
        <div class="pagination-controls">
          <button :disabled="meta.current_page <= 1" @click="changePage(meta.current_page - 1)">‹</button>
          <button v-for="p in pageNumbers" :key="p" :class="{ active: p === meta.current_page }" @click="changePage(p)">{{ p }}</button>
          <button :disabled="meta.current_page >= meta.last_page" @click="changePage(meta.current_page + 1)">›</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { usersApi } from '@/api/users'
import { useToastStore } from '@/stores/toast'
import CellRenderer from '@/components/common/CellRenderer.vue'

const toast = useToastStore()
const users = ref<any[]>([])
const loading = ref(true)
const meta = ref({ total: 0, per_page: 20, current_page: 1, last_page: 1 })
const filters = ref({ search: '', status: '', role: '' })

let debounceTimer: ReturnType<typeof setTimeout>
function debouncedLoad() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(load, 400)
}

async function load() {
  loading.value = true
  try {
    const params: Record<string, unknown> = {
      page: meta.value.current_page,
      per_page: meta.value.per_page,
    }
    if (filters.value.search) params.search = filters.value.search
    if (filters.value.status) params.status = filters.value.status
    if (filters.value.role) params.role = filters.value.role

    const res = await usersApi.list(params)
    users.value = res.data.data
    meta.value = res.data.meta
  } catch {
    toast.error('ユーザー一覧の取得に失敗しました')
  } finally {
    loading.value = false
  }
}

function changePage(page: number) {
  meta.value.current_page = page
  load()
}

function resetFilters() {
  filters.value = { search: '', status: '', role: '' }
  meta.value.current_page = 1
  load()
}

const pageNumbers = computed(() => {
  const pages = []
  for (let i = Math.max(1, meta.value.current_page - 2); i <= Math.min(meta.value.last_page, meta.value.current_page + 2); i++) {
    pages.push(i)
  }
  return pages
})

function roleLabel(role: string) {
  const labels: Record<string, string> = {
    system_admin: 'システム管理者', head_admin: '本部管理者',
    branch_admin: '校舎管理者', staff: '教室スタッフ',
  }
  return labels[role] ?? role
}

function roleColor(role: string) {
  const colors: Record<string, string> = {
    system_admin: 'tone-danger', head_admin: 'tone-warning',
    branch_admin: 'tone-primary', staff: 'tone-neutral',
  }
  return colors[role] ?? 'tone-neutral'
}

onMounted(load)
</script>
