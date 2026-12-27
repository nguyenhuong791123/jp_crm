<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">業務フロー管理</h1>
      <button class="btn btn-primary" @click="showCreateModal = true">＋ 新規作成</button>
    </div>

    <div class="crm-card">
      <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
      <div v-else-if="flows.length === 0" class="empty-state">
        <div class="empty-icon">📋</div>
        <div class="empty-title">業務フローがありません</div>
      </div>
      <table v-else class="crm-table">
        <thead>
          <tr>
            <th>コード</th>
            <th>名称</th>
            <th>説明</th>
            <th>ステップ数</th>
            <th>有効</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="flow in flows" :key="flow.id" @click="$router.push(`/maintenance/business-flows/${flow.id}`)">
            <td><span class="code-badge">{{ flow.code }}</span></td>
            <td>{{ flow.name }}</td>
            <td style="font-size:12px;color:var(--color-text-secondary)">{{ flow.description }}</td>
            <td>{{ flow.steps?.length ?? 0 }}</td>
            <td>
              <span :class="['status-badge', flow.is_active ? 'tone-primary' : 'tone-neutral']">
                {{ flow.is_active ? '有効' : '無効' }}
              </span>
            </td>
            <td @click.stop>
              <button class="btn btn-secondary btn-sm" @click="$router.push(`/maintenance/business-flows/${flow.id}`)">詳細</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- 新規作成モーダル -->
    <div v-if="showCreateModal" class="modal-overlay" @click.self="showCreateModal = false">
      <div class="modal-box">
        <div class="modal-header">
          <span class="modal-title">業務フロー新規作成</span>
          <button class="modal-close" @click="showCreateModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">コード <span class="required">*</span></label>
            <input v-model="form.code" class="form-control" placeholder="例: trial_to_enrollment" />
          </div>
          <div class="mb-3">
            <label class="form-label">名称 <span class="required">*</span></label>
            <input v-model="form.name" class="form-control" placeholder="例: 体験申込〜入会フロー" />
          </div>
          <div class="mb-3">
            <label class="form-label">説明</label>
            <textarea v-model="form.description" class="form-control" rows="3"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="showCreateModal = false">キャンセル</button>
          <button class="btn btn-primary" :disabled="creating" @click="create">作成する</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { businessFlowsApi } from '@/api/maintenance'
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()
const flows = ref<any[]>([])
const loading = ref(true)
const showCreateModal = ref(false)
const creating = ref(false)
const form = ref({ code: '', name: '', description: '' })

async function load() {
  loading.value = true
  try {
    const res = await businessFlowsApi.list()
    flows.value = res.data.data
  } catch {
    toast.error('業務フローの取得に失敗しました')
  } finally {
    loading.value = false
  }
}

async function create() {
  if (!form.value.code || !form.value.name) {
    toast.error('コードと名称は必須です')
    return
  }
  creating.value = true
  try {
    await businessFlowsApi.create({
      ...form.value,
      lanes: [],
      steps: [],
      is_active: true,
    })
    toast.success('業務フローを作成しました')
    showCreateModal.value = false
    form.value = { code: '', name: '', description: '' }
    await load()
  } catch {
    toast.error('作成に失敗しました')
  } finally {
    creating.value = false
  }
}

onMounted(load)
</script>
