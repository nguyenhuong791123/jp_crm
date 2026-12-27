<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-3">
      <button class="btn btn-secondary btn-sm" @click="$router.push('/maintenance/business-flows')">← 一覧に戻る</button>
      <h1 class="page-title">{{ flow?.name ?? '業務フロー詳細' }}</h1>
    </div>

    <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
    <div v-else-if="!flow" class="empty-state">
      <div class="empty-title">業務フローが見つかりません</div>
    </div>
    <div v-else>
      <!-- 基本情報 -->
      <div class="crm-card mb-3">
        <div class="form-section-title">基本情報</div>
        <div class="detail-grid">
          <div class="detail-item"><div class="di-label">コード</div><div class="di-value"><span class="code-badge">{{ flow.code }}</span></div></div>
          <div class="detail-item"><div class="di-label">説明</div><div class="di-value">{{ flow.description ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">有効</div><div class="di-value">
            <span :class="['status-badge', flow.is_active ? 'tone-primary' : 'tone-neutral']">{{ flow.is_active ? '有効' : '無効' }}</span>
          </div></div>
        </div>
      </div>

      <!-- レーン -->
      <div class="crm-card mb-3">
        <div class="form-section-title">レーン（担当者）</div>
        <div class="d-flex gap-2 flex-wrap">
          <span v-for="lane in flow.lanes" :key="lane" class="badge" style="background:var(--color-background);border:1px solid var(--color-border);color:var(--color-text-primary);padding:4px 10px;">
            {{ lane }}
          </span>
        </div>
      </div>

      <!-- ステップ -->
      <div class="crm-card">
        <div class="form-section-title">ステップ一覧</div>
        <div class="swimlane">
          <div class="lane">
            <div class="lane-steps">
              <template v-for="(step, idx) in flow.steps" :key="step.id">
                <div :class="['step-box', `step-${step.type}`]">
                  <div style="font-size:11px;color:var(--color-text-secondary);margin-bottom:2px;">{{ step.actor }}</div>
                  <div style="font-size:12px;font-weight:600;">{{ step.label }}</div>
                  <div v-if="step.module" style="font-size:10px;color:var(--color-primary);margin-top:2px;">{{ step.module }}</div>
                </div>
                <div v-if="idx < flow.steps.length - 1" class="step-arrow">→</div>
              </template>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { businessFlowsApi } from '@/api/maintenance'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const toast = useToastStore()
const flow = ref<any>(null)
const loading = ref(true)

async function load() {
  loading.value = true
  try {
    const res = await businessFlowsApi.get(Number(route.params.id))
    flow.value = res.data.data
  } catch {
    toast.error('業務フローの取得に失敗しました')
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>
