<template>
  <div>
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h1 class="page-title">ワークフロー管理</h1>
      <button class="btn btn-primary" @click="showCreateModal = true">＋ 新規作成</button>
    </div>

    <div class="crm-card">
      <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
      <div v-else-if="workflows.length === 0" class="empty-state">
        <div class="empty-icon">🔄</div>
        <div class="empty-title">ワークフローがありません</div>
        <div class="empty-desc">「新規作成」ボタンからワークフローを作成してください</div>
      </div>
      <table v-else class="crm-table">
        <thead>
          <tr>
            <th>コード</th>
            <th>名称</th>
            <th>モジュール</th>
            <th>状態数</th>
            <th>遷移数</th>
            <th>有効</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="wf in workflows" :key="wf.id" @click="$router.push(`/maintenance/workflows/${wf.id}`)">
            <td><span class="code-badge">{{ wf.code }}</span></td>
            <td>{{ wf.name }}</td>
            <td>{{ wf.module }}</td>
            <td>{{ wf.states?.length ?? 0 }}</td>
            <td>{{ wf.transitions?.length ?? 0 }}</td>
            <td>
              <span :class="['status-badge', wf.is_active ? 'tone-primary' : 'tone-neutral']">
                {{ wf.is_active ? '有効' : '無効' }}
              </span>
            </td>
            <td @click.stop>
              <button class="btn btn-secondary btn-sm" @click="$router.push(`/maintenance/workflows/${wf.id}`)">詳細</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- 新規作成モーダル -->
    <div v-if="showCreateModal" class="modal-overlay" @click.self="showCreateModal = false">
      <div class="modal-box">
        <div class="modal-header">
          <span class="modal-title">ワークフロー新規作成</span>
          <button class="modal-close" @click="showCreateModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">コード <span class="required">*</span></label>
            <input v-model="form.code" class="form-control" placeholder="例: student_workflow" />
          </div>
          <div class="mb-3">
            <label class="form-label">名称 <span class="required">*</span></label>
            <input v-model="form.name" class="form-control" placeholder="例: 在籍生徒ステータスワークフロー" />
          </div>
          <div class="mb-3">
            <label class="form-label">モジュール <span class="required">*</span></label>
            <input v-model="form.module" class="form-control" placeholder="例: enrolled_students" />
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
import { workflowsApi } from '@/api/maintenance'
import { useToastStore } from '@/stores/toast'

const toast = useToastStore()
const workflows = ref<any[]>([])
const loading = ref(true)
const showCreateModal = ref(false)
const creating = ref(false)
const form = ref({ code: '', name: '', module: '' })

async function load() {
  loading.value = true
  try {
    const res = await workflowsApi.list()
    workflows.value = res.data.data
  } catch {
    toast.error('ワークフローの取得に失敗しました')
  } finally {
    loading.value = false
  }
}

async function create() {
  if (!form.value.code || !form.value.name || !form.value.module) {
    toast.error('必須項目を入力してください')
    return
  }
  creating.value = true
  try {
    await workflowsApi.create({ ...form.value, is_active: true })
    toast.success('ワークフローを作成しました')
    showCreateModal.value = false
    form.value = { code: '', name: '', module: '' }
    await load()
  } catch {
    toast.error('作成に失敗しました')
  } finally {
    creating.value = false
  }
}

onMounted(load)
</script>
