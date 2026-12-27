<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-3">
      <button class="btn btn-secondary btn-sm" @click="$router.push('/maintenance/workflows')">← 一覧に戻る</button>
      <h1 class="page-title">{{ workflow?.name ?? 'ワークフロー詳細' }}</h1>
    </div>

    <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
    <div v-else-if="!workflow" class="empty-state">
      <div class="empty-title">ワークフローが見つかりません</div>
    </div>
    <div v-else>
      <!-- 基本情報 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">基本情報</div>
        <div class="detail-grid">
          <div class="detail-item"><div class="di-label">コード</div><div class="di-value"><span class="code-badge">{{ workflow.code }}</span></div></div>
          <div class="detail-item"><div class="di-label">モジュール</div><div class="di-value">{{ workflow.module }}</div></div>
          <div class="detail-item"><div class="di-label">有効</div><div class="di-value">
            <span :class="['status-badge', workflow.is_active ? 'tone-primary' : 'tone-neutral']">{{ workflow.is_active ? '有効' : '無効' }}</span>
          </div></div>
          <div class="detail-item"><div class="di-label">バージョン</div><div class="di-value">{{ workflow.state_version }}</div></div>
        </div>
      </div>

      <!-- ステータス一覧 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">ステータス一覧</div>
        <div v-if="!workflow.states?.length" class="empty-state" style="padding:1rem;">
          <div class="empty-desc">ステータスがありません</div>
        </div>
        <table v-else class="crm-table">
          <thead>
            <tr>
              <th>コード</th>
              <th>ラベル</th>
              <th>トーン</th>
              <th>種別</th>
              <th>順序</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="state in workflow.states" :key="state.id">
              <td><span class="code-badge">{{ state.code }}</span></td>
              <td><span :class="['status-badge', `tone-${state.tone}`]">{{ state.label }}</span></td>
              <td>{{ state.tone }}</td>
              <td>{{ state.kind }}</td>
              <td>{{ state.sort_order }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- 遷移ルール一覧 -->
      <div class="crm-card">
        <div class="form-section-title">遷移ルール</div>
        <div v-if="!workflow.transitions?.length" class="empty-state" style="padding:1rem;">
          <div class="empty-desc">遷移ルールがありません</div>
        </div>
        <table v-else class="crm-table">
          <thead>
            <tr>
              <th>遷移元</th>
              <th>アクション</th>
              <th>遷移先</th>
              <th>実行ロール</th>
              <th>条件</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="t in workflow.transitions" :key="t.id">
              <td><span class="code-badge">{{ t.from_state }}</span></td>
              <td>{{ t.action }}</td>
              <td><span class="code-badge">{{ t.to_state }}</span></td>
              <td>{{ t.actor_role }}</td>
              <td style="font-size:11px;color:var(--color-text-secondary)">{{ t.condition ?? '-' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { workflowsApi } from '@/api/maintenance'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const toast = useToastStore()
const workflow = ref<any>(null)
const loading = ref(true)

async function load() {
  loading.value = true
  try {
    const res = await workflowsApi.get(Number(route.params.id))
    workflow.value = res.data.data
  } catch {
    toast.error('ワークフローの取得に失敗しました')
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>
