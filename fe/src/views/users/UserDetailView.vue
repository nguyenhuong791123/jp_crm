<template>
  <div>
    <div class="d-flex align-items-center gap-3 mb-3">
      <button class="btn btn-secondary btn-sm" @click="$router.push('/users')">← 一覧に戻る</button>
      <h1 class="page-title">ユーザー詳細</h1>
      <div class="ms-auto d-flex gap-2">
        <router-link :to="`/users/${user?.id}/edit`" class="btn btn-secondary btn-sm">編集</router-link>
      </div>
    </div>

    <div v-if="loading" class="loading-spinner"><div class="spinner"></div></div>
    <div v-else-if="!user" class="empty-state"><div class="empty-title">ユーザーが見つかりません</div></div>
    <div v-else>
      <div class="summary-cards mb-4">
        <div class="summary-item">
          <div class="s-label">ユーザーID</div>
          <div class="s-value" style="font-size:14px;"><span class="code-badge">{{ user.user_code }}</span></div>
        </div>
        <div class="summary-item">
          <div class="s-label">ロール</div>
          <div class="s-value" style="font-size:13px;">{{ roleLabel(user.role) }}</div>
        </div>
        <div class="summary-item">
          <div class="s-label">ステータス</div>
          <div class="s-value"><CellRenderer type="status" :value="user.status" /></div>
        </div>
        <div class="summary-item">
          <div class="s-label">MFA</div>
          <div class="s-value">{{ user.mfa_enabled ? '設定済' : '未設定' }}</div>
        </div>
      </div>

      <div class="crm-card mb-3">
        <div class="form-section-title">基本情報</div>
        <div class="detail-grid">
          <div class="detail-item"><div class="di-label">氏名</div><div class="di-value">{{ user.last_name_kanji }} {{ user.first_name_kanji }}</div></div>
          <div class="detail-item"><div class="di-label">フリガナ</div><div class="di-value">{{ user.last_name_kana }} {{ user.first_name_kana }}</div></div>
          <div class="detail-item"><div class="di-label">メールアドレス</div><div class="di-value">{{ user.email }}</div></div>
          <div class="detail-item"><div class="di-label">所属校舎</div><div class="di-value">{{ user.branch_id ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">役職</div><div class="di-value">{{ user.job_title ?? '-' }}</div></div>
          <div class="detail-item"><div class="di-label">最終ログイン</div><div class="di-value"><CellRenderer type="date" :value="user.last_login_at" /></div></div>
        </div>
      </div>

      <div class="crm-card">
        <div class="form-section-title">操作履歴</div>
        <div class="timeline">
          <div v-for="log in user.audit_logs" :key="log.id" class="timeline-item">
            <div class="timeline-time">{{ log.created_at?.slice(0, 16).replace('T', ' ') }} — {{ log.user_name }}</div>
            <div class="timeline-content">{{ log.action }}: {{ log.target_label }}</div>
          </div>
          <div v-if="!user.audit_logs?.length" class="empty-state" style="padding:1rem;">
            <div class="empty-desc">操作履歴がありません</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { usersApi } from '@/api/users'
import { useToastStore } from '@/stores/toast'
import CellRenderer from '@/components/common/CellRenderer.vue'

const route = useRoute()
const toast = useToastStore()
const user = ref<any>(null)
const loading = ref(true)

function roleLabel(role: string) {
  const labels: Record<string, string> = {
    system_admin: 'システム管理者', head_admin: '本部管理者',
    branch_admin: '校舎管理者', staff: '教室スタッフ',
  }
  return labels[role] ?? role
}

async function load() {
  loading.value = true
  try {
    const res = await usersApi.get(Number(route.params.id))
    user.value = res.data.data
  } catch {
    toast.error('ユーザー情報の取得に失敗しました')
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>
