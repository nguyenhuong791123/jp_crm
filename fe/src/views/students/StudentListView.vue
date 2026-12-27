<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">在籍生徒管理</h1>
      <router-link to="/students/new" class="btn btn-primary">＋ 新規生徒登録</router-link>
    </div>

    <!-- フィルタ -->
    <div class="crm-card mb-3">
      <div class="row g-2">
        <div class="col-md-3">
          <input v-model="filters.search" class="form-control" placeholder="氏名・生徒番号で検索" @input="debouncedLoad" />
        </div>
        <div class="col-md-2">
          <select v-model="filters.status" class="form-select" @change="load">
            <option value="">すべてのステータス</option>
            <option value="trial_applied">体験申込</option>
            <option value="trial_done">体験済</option>
            <option value="enrolled">入会</option>
            <option value="active">受講中</option>
            <option value="suspended">休会</option>
            <option value="graduated">卒業</option>
            <option value="withdrawn">退会</option>
          </select>
        </div>
        <div class="col-md-2">
          <select v-model="filters.course" class="form-select" @change="load">
            <option value="">すべてのコース</option>
            <option value="英語塾 J PREP">英語塾 J PREP</option>
            <option value="J PREP Kids">J PREP Kids</option>
            <option value="J PREP A+">J PREP A+</option>
            <option value="Sunnyside International Kindergarten">Sunnyside</option>
          </select>
        </div>
        <div class="col-md-2">
          <select v-model="filters.school_branch" class="form-select" @change="load">
            <option value="">すべての校舎</option>
            <option value="渋谷校">渋谷校</option>
            <option value="自由が丘校">自由が丘校</option>
            <option value="吉祥寺校">吉祥寺校</option>
            <option value="二子玉川校">二子玉川校</option>
            <option value="目黒校">目黒校</option>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button class="btn btn-secondary" @click="resetFilters">リセット</button>
        </div>
      </div>
    </div>

    <!-- テーブル -->
    <div class="crm-card">
      <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
      <div v-else-if="students.length === 0" class="empty-state">
        <div class="empty-icon">🎓</div>
        <div class="empty-title">生徒が見つかりません</div>
        <div class="empty-desc">フィルタを変更するか、新規登録してください</div>
      </div>
      <table v-else class="crm-table">
        <thead>
          <tr>
            <th @click="toggleSort('student_code')">生徒番号 {{ sortIcon('student_code') }}</th>
            <th @click="toggleSort('last_name')">氏名 {{ sortIcon('last_name') }}</th>
            <th>コース</th>
            <th>校舎</th>
            <th @click="toggleSort('status')">ステータス {{ sortIcon('status') }}</th>
            <th @click="toggleSort('attendance_rate')">出席率 {{ sortIcon('attendance_rate') }}</th>
            <th @click="toggleSort('enrollment_start_date')">入学日 {{ sortIcon('enrollment_start_date') }}</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="s in students" :key="s.id" @click="$router.push(`/students/${s.id}`)">
            <td><span class="code-badge">{{ s.student_code }}</span></td>
            <td>
              <div class="user-chip">
                <div class="avatar">{{ s.last_name?.charAt(0) }}</div>
                <div>
                  <div>{{ s.last_name }} {{ s.first_name }}</div>
                  <div style="font-size:11px;color:var(--color-text-secondary);">{{ s.last_name_kana }} {{ s.first_name_kana }}</div>
                </div>
              </div>
            </td>
            <td style="font-size:12px;">{{ s.course }}</td>
            <td style="font-size:12px;">{{ s.school_branch }}</td>
            <td><CellRenderer type="status" :value="s.status" /></td>
            <td><CellRenderer type="progress" :value="s.attendance_rate ?? 0" /></td>
            <td><CellRenderer type="date" :value="s.enrollment_start_date" /></td>
            <td @click.stop>
              <router-link :to="`/students/${s.id}`" class="btn btn-secondary btn-sm">詳細</router-link>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- ページネーション -->
      <div v-if="meta.last_page > 1" class="crm-pagination">
        <span>{{ meta.total }}件中 {{ (meta.current_page - 1) * meta.per_page + 1 }}〜{{ Math.min(meta.current_page * meta.per_page, meta.total) }}件</span>
        <div class="pagination-controls">
          <button :disabled="meta.current_page <= 1" @click="changePage(meta.current_page - 1)">‹</button>
          <button
            v-for="p in pageNumbers"
            :key="p"
            :class="{ active: p === meta.current_page }"
            @click="changePage(p)"
          >{{ p }}</button>
          <button :disabled="meta.current_page >= meta.last_page" @click="changePage(meta.current_page + 1)">›</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { studentsApi } from '@/api/students'
import { useToastStore } from '@/stores/toast'
import CellRenderer from '@/components/common/CellRenderer.vue'

const toast = useToastStore()
const students = ref<any[]>([])
const loading = ref(true)
const meta = ref({ total: 0, per_page: 20, current_page: 1, last_page: 1 })
const sortBy = ref('created_at')
const sortDir = ref<'asc' | 'desc'>('desc')

const filters = ref({
  search: '',
  status: '',
  course: '',
  school_branch: '',
})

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
      sort_by: sortBy.value,
      sort_dir: sortDir.value,
    }
    if (filters.value.search) params.search = filters.value.search
    if (filters.value.status) params.status = filters.value.status
    if (filters.value.course) params.course = filters.value.course
    if (filters.value.school_branch) params.school_branch = filters.value.school_branch

    const res = await studentsApi.list(params)
    students.value = res.data.data
    meta.value = res.data.meta
  } catch {
    toast.error('生徒一覧の取得に失敗しました')
  } finally {
    loading.value = false
  }
}

function toggleSort(col: string) {
  if (sortBy.value === col) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = col
    sortDir.value = 'asc'
  }
  load()
}

function sortIcon(col: string) {
  if (sortBy.value !== col) return '↕'
  return sortDir.value === 'asc' ? '↑' : '↓'
}

function changePage(page: number) {
  meta.value.current_page = page
  load()
}

function resetFilters() {
  filters.value = { search: '', status: '', course: '', school_branch: '' }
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

onMounted(load)
</script>
