<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">保護者管理</h1>
      <router-link to="/guardians/new" class="btn btn-primary">＋ 保護者を新規登録</router-link>
    </div>

    <!-- フィルタ -->
    <div class="crm-card mb-3">
      <div class="row g-2">
        <div class="col-md-3">
          <input v-model="filters.search" class="form-control" placeholder="氏名・電話・メールで検索" @input="debouncedLoad" />
        </div>
        <div class="col-md-2">
          <select v-model="filters.consent_status" class="form-select" @change="load">
            <option value="">すべての同意状態</option>
            <option value="registered">登録済（同意未取得）</option>
            <option value="consented">同意済</option>
            <option value="consent_revoked">同意撤回</option>
            <option value="deletion_requested">削除依頼中</option>
          </select>
        </div>
        <div class="col-md-2">
          <select v-model="filters.school" class="form-select" @change="load">
            <option value="">すべての校舎</option>
            <option value="渋谷校">渋谷校</option>
            <option value="自由が丘校">自由が丘校</option>
            <option value="吉祥寺校">吉祥寺校</option>
            <option value="二子玉川校">二子玉川校</option>
            <option value="目黒校">目黒校</option>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          FILE: fe/src/views/guardians/GuardianListView.vue
```vue
<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">保護者管理</h1>
      <router-link to="/guardians/new" class="btn btn-primary">＋ 保護者を新規登録</router-link>
    </div>

    <div class="crm-card mb-3">
      <div class="row g-2">
        <div class="col-md-3">
          <input v-model="filters.search" class="form-control" placeholder="氏名・電話・メールで検索" @input="debouncedLoad" />
        </div>
        <div class="col-md-2">
          <select v-model="filters.consent_status" class="form-select" @change="load">
            <option value="">すべての同意状態</option>
            <option value="registered">登録済（同意未取得）</option>
            <option value="consented">同意済</option>
            <option value="consent_revoked">同意撤回</option>
            <option value="deletion_requested">削除依頼中</option>
          </select>
        </div>
        <div class="col-md-2">
          <select v-model="filters.school" class="form-select" @change="load">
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

    <div class="crm-card">
      <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
      <div v-else-if="guardians.length === 0" class="empty-state">
        <div class="empty-icon">👨‍👩‍👧</div>
        <div class="empty-title">保護者が見つかりません</div>
      </div>
      <table v-else class="crm-table">
        <thead>
          <tr>
            <th>保護者コード</th>
            <th>氏名</th>
            <th>続柄</th>
            <th>校舎</th>
            <th>電話番号</th>
            <th>同意ステータス</th>
            <th>生徒数</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="g in guardians" :key="g.id" @click="$router.push(`/guardians/${g.id}`)">
            <td><span class="code-badge">{{ g.guardian_code }}</span></td>
            <td>
              <div class="user-chip">
                <div class="avatar">{{ g.last_name?.charAt(0) }}</div>
                <div>
                  <div>{{ g.last_name }} {{ g.first_name }}</div>
                  <div style="font-size:11px;color:var(--color-text-secondary);">{{ g.last_name_kana }} {{ g.first_name_kana }}</div>
                </div>
              </div>
            </td>
            <td>{{ g.relationship ?? '-' }}</td>
            <td>{{ g.school ?? '-' }}</td>
            <td>{{ g.phone_primary }}</td>
            <td><CellRenderer type="status" :value="g.consent_status" /></td>
            <td>{{ g.students_count ?? 0 }}名</td>
            <td @click.stop>
              <router-link :to="`/guardians/${g.id}`" class="btn btn-secondary btn-sm">詳細</router-link>
            </td>
          </tr>
        </tbody>
      </table>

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
import { guardiansApi } from '@/api/guardians'
import { useToastStore } from '@/stores/toast'
import CellRenderer from '@/components/common/CellRenderer.vue'

const toast = useToastStore()
const guardians = ref<any[]>([])
const loading = ref(true)
const meta = ref({ total: 0, per_page: 20, current_page: 1, last_page: 1 })

const filters = ref({ search: '', consent_status: '', school: '' })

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
    if (filters.value.consent_status) params.consent_status = filters.value.consent_status
    if (filters.value.school) params.school = filters.value.school

    const res = await guardiansApi.list(params)
    guardians.value = res.data.data
    meta.value = res.data.meta
  } catch {
    toast.error('保護者一覧の取得に失敗しました')
  } finally {
    loading.value = false
  }
}

function changePage(page: number) {
  meta.value.current_page = page
  load()
}

function resetFilters() {
  filters.value = { search: '', consent_status: '', school: '' }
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
```
