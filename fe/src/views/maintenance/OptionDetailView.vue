<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-3">
      <button class="btn btn-secondary btn-sm" @click="$router.push('/maintenance/options')">← 一覧に戻る</button>
      <h1 class="page-title">{{ group?.name ?? '選択肢詳細' }}</h1>
    </div>

    <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
    <div v-else-if="!group" class="empty-state">
      <div class="empty-title">グループが見つかりません</div>
    </div>
    <div v-else>
      <div class="crm-card mb-3">
        <div class="form-section-title">グループ情報</div>
        <div class="detail-grid">
          <div class="detail-item"><div class="di-label">コード</div><div class="di-value"><span class="code-badge">{{ group.code }}</span></div></div>
          <div class="detail-item"><div class="di-label">説明</div><div class="di-value">{{ group.description ?? '-' }}</div></div>
        </div>
      </div>

      <div class="crm-card">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <div class="form-section-title" style="margin-bottom:0;">選択肢一覧</div>
          <button class="btn btn-primary btn-sm" @click="showAddModal = true">＋ 追加</button>
        </div>
        <table class="crm-table">
          <thead>
            <tr>
              <th>コード</th>
              <th>ラベル</th>
              <th>順序</th>
              <th>デフォルト</th>
              <th>有効</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in group.items" :key="item.id">
              <td><span class="code-badge">{{ item.code }}</span></td>
              <td>{{ item.label }}</td>
              <td>{{ item.sort_order }}</td>
              <td>{{ item.is_default ? '✓' : '' }}</td>
              <td>
                <span :class="['status-badge', item.is_active ? 'tone-primary' : 'tone-neutral']">
                  {{ item.is_active ? '有効' : '無効' }}
                </span>
              </td>
              <td>
                <button class="btn btn-secondary btn-sm" @click="deactivate(item)">無効化</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- 追加モーダル -->
    <div v-if="showAddModal" class="modal-overlay" @click.self="showAddModal = false">
      <div class="modal-box modal-sm">
        <div class="modal-header">
          <span class="modal-title">選択肢を追加</span>
          <button class="modal-close" @click="showAddModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">コード <span class="required">*</span></label>
            <input v-model="addForm.code" class="form-control" placeholder="例: tokyo_0" />
          </div>
          <div class="mb-3">
            <label class="form-label">ラベル <span class="required">*</span></label>
            <input v-model="addForm.label" class="form-control" placeholder="例: 東京都" />
          </div>
          <div class="mb-3">
            <label class="form-label">順序</label>
            <input v-model.number="addForm.sort_order" type="number" class="form-control" />
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="showAddModal = false">キャンセル</button>
          <button class="btn btn-primary" :disabled="adding" @click="addItem">追加する</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { optionsApi } from '@/api/maintenance'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const toast = useToastStore()
const group = ref<any>(null)
const loading = ref(true)
const showAddModal = ref(false)
const adding = ref(false)
const addForm = ref({ code: '', label: '', sort_order: 1 })

async function load() {
  loading.value = true
  try {
    const res = await optionsApi.get(Number(route.params.id))
    group.value = res.data.data
  } catch {
    toast.error('選択肢グループの取得に失敗しました')
  } finally {
    loading.value = false
  }
}

async function addItem() {
  if (!addForm.value.code || !addForm.value.label) {
    toast.error('コードとラベルは必須です')
    return
  }
  adding.value = true
  try {
    await optionsApi.addItem(Number(route.params.id), addForm.value)
    toast.success('選択肢を追加しました')
    showAddModal.value = false
    addForm.value = { code: '', label: '', sort_order: 1 }
    await load()
  } catch {
    toast.error('追加に失敗しました')
  } finally {
    adding.value = false
  }
}

async function deactivate(item: any) {
  try {
    await optionsApi.deleteItem(item.id)
    toast.success('無効化しました')
    await load()
  } catch {
    toast.error('無効化に失敗しました')
  }
}

onMounted(load)
</script>
