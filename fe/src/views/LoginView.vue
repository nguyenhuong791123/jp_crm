<template>
  <div class="login-page">
    <div class="login-card">
      <!-- ロゴ -->
      <div class="login-logo">
        <div class="brand-logo-lg">J</div>
        <div>
          <div class="login-title">J PREP 新CRMシステム</div>
          <div class="login-sub">学習塾向け顧客管理システム</div>
        </div>
      </div>

      <div v-if="error" class="alert alert-danger" style="font-size:13px;">{{ error }}</div>

      <!-- デモログイン -->
      <div class="demo-section">
        <div class="demo-label">デモアカウントでログイン</div>
        <div class="d-grid gap-2">
          <button
            v-for="demo in demoRoles"
            :key="demo.role"
            class="btn btn-outline-primary demo-btn"
            :disabled="loading"
            @click="demoLogin(demo.role)"
          >
            <span class="demo-icon">{{ demo.icon }}</span>
            <span>{{ demo.label }}</span>
            <span class="demo-badge">{{ demo.badge }}</span>
          </button>
        </div>
      </div>

      <div v-if="loading" class="text-center mt-3">
        <div class="loading-spinner" style="padding:1rem;">
          <div class="spinner"></div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const loading = ref(false)
const error = ref('')

const demoRoles = [
  { role: 'system_admin', label: 'システム管理者', icon: '🔧', badge: '全権限' },
  { role: 'head_admin', label: '本部管理者', icon: '🏢', badge: '本部' },
  { role: 'branch_admin', label: '校舎管理者', icon: '🏫', badge: '校舎' },
  { role: 'staff', label: '教室スタッフ', icon: '👩‍🏫', badge: 'スタッフ' },
]

async function demoLogin(role: string) {
  loading.value = true
  error.value = ''
  try {
    await auth.demoLogin(role)
    router.push('/dashboard')
  } catch (e: unknown) {
    error.value = 'ログインに失敗しました。再度お試しください。'
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.login-page {
  min-height: 100vh;
  background: var(--color-background);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}

.login-card {
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-card);
  box-shadow: var(--shadow-card);
  padding: 2.5rem 2rem;
  width: 100%;
  max-width: 420px;
}

.login-logo {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 2rem;
  padding-bottom: 1.5rem;
  border-bottom: 1px solid var(--color-border);
}

.brand-logo-lg {
  width: 52px;
  height: 52px;
  border-radius: var(--radius-control);
  background: var(--color-primary);
  color: #fff;
  display: grid;
  place-items: center;
  font-weight: 700;
  font-size: 24px;
  flex-shrink: 0;
}

.login-title {
  font-size: 18px;
  font-weight: 700;
  color: var(--color-text-primary);
}

.login-sub {
  font-size: 12px;
  color: var(--color-text-secondary);
}

.demo-section {
  margin-top: 1rem;
}

.demo-label {
  font-size: 12px;
  font-weight: 600;
  color: var(--color-text-secondary);
  margin-bottom: 0.75rem;
  text-align: center;
}

.demo-btn {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.65rem 1rem;
  font-size: 13px;
  border-radius: var(--radius-control) !important;
  border-color: var(--color-border) !important;
  color: var(--color-text-primary) !important;
  background: var(--color-surface) !important;
  transition: background 0.15s;

  &:hover {
    background: rgba(18,60,126,0.05) !important;
    border-color: var(--color-primary) !important;
    color: var(--color-primary) !important;
  }
}

.demo-icon { font-size: 16px; }

.demo-badge {
  margin-left: auto;
  font-size: 10px;
  background: rgba(18,60,126,0.1);
  color: var(--color-primary);
  padding: 2px 8px;
  border-radius: 999px;
  font-weight: 600;
}
</style>
