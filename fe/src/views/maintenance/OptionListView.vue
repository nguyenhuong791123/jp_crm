<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">選択肢管理</h1>
    </div>

    <div class="crm-card">
      <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
      <div v-else-if="groups.length === 0" class="empty-state">
        <div class="empty-icon">📝</div>
        <div class="empty-title">選択肢グループがありません</div>
      </div>
      <table v-else class="crm-table">
        <thead>
          <tr>
            <th>コード</th>
            <th>グループ名</th>
            <th>選択肢数</th>
            <th>有効</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="group in groups" :key="group.id" @click="$router.push(`/maintenance/options/${group.id}`)">
            <td><span class="code-badge">{{ group.code }}</span></td>
            <td>{{ group.name }}</td>
            <td>{{ group.items_count ?? 0 }}</td>
            <td>
              <span :class="['status-badge', group.is_active ? 'tone-primary' : 'tone-neutral']">
                {{ group.is_active ? '有効' : '無効' }}
              </span>
            </td>
            <td @click.stop>
              <button class="btn btn-secondary btn-sm" @click="$router.push(`/maintenance/options/${group.id}`)">詳細</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { optionsApi } from '@/api/maintenance'
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()
const groups = ref<any[]>([])
const loading = ref(true)

async function load() {
  loading.value = true
  try {
    const res = await optionsApi.list()
    groups.value = res.data.data
  } catch {
    toast.error('選択肢グループの取得に失敗しました')
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>
